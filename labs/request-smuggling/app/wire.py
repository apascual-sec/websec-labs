"""Reading HTTP off a socket, by hand.

Both the counter and the departments behind it use this file, and each reads a request by a
rule of its own (see `read_body`). Where a request ends is decided by whoever is reading:
when two readers on the same connection decide differently, what one of them left unread is
the beginning of the next request for the other.
"""
import select
import socket

LIMIT = 256 * 1024


class Wire:
    """A socket and what has been read from it and not used yet."""

    def __init__(self, sock, timeout):
        self.sock = sock
        self.sock.settimeout(timeout)
        self.buffer = b""
        self.closed = False
        self.quiet = False                 # it stopped talking in the middle of something

    def fill(self):
        """Reads some more. False when the other side has closed, gone quiet or sent too much."""
        if self.closed or len(self.buffer) > LIMIT:
            return False
        try:
            data = self.sock.recv(65536)
        except socket.timeout:
            self.quiet = True
            data = b""
        except OSError:
            data = b""
        if not data:
            self.closed = True
            return False
        self.buffer += data
        return True

    def until(self, marker):
        """Everything up to and including the marker, or None."""
        while marker not in self.buffer:
            if not self.fill():
                return None
        cut = self.buffer.index(marker) + len(marker)
        taken, self.buffer = self.buffer[:cut], self.buffer[cut:]
        return taken

    def exactly(self, count):
        """That many bytes, or None."""
        while len(self.buffer) < count:
            if not self.fill():
                return None
        taken, self.buffer = self.buffer[:count], self.buffer[count:]
        return taken

    def waiting(self):
        """Is there anything to read that nobody asked for, or has the other side closed?"""
        if self.buffer or self.closed:
            return True
        try:
            readable, _, _ = select.select([self.sock], [], [], 0)
        except (OSError, ValueError):
            return True
        return bool(readable)

    def send(self, data):
        try:
            self.sock.sendall(data)
            return True
        except OSError:
            self.closed = True
            return False

    def close(self):
        self.closed = True
        try:
            self.sock.close()
        except OSError:
            pass


class Request:
    """A request line and its header lines, kept exactly as they were written."""

    def __init__(self, raw):
        lines = raw[:-4].split(b"\r\n")
        self.line = lines[0]
        self.lines = lines[1:]                      # header lines as bytes, untouched
        parts = self.line.split(b" ")
        self.well_formed = len(parts) == 3 and parts[1].startswith(b"/") and parts[2] in (b"HTTP/1.1", b"HTTP/1.0")
        self.method = parts[0].decode("latin1") if parts else ""
        self.target = parts[1].decode("latin1") if len(parts) > 1 else ""
        self.version = parts[2].decode("latin1") if len(parts) > 2 else ""
        self.path = self.target.split("?", 1)[0]
        self.query = self.target.split("?", 1)[1] if "?" in self.target else ""
        self.body = b""

    def headers(self):
        """(name, value) pairs. A name is what stands before the first colon, in lower case and
        otherwise as written: "Content-Length " with a blank is another name."""
        pairs = []
        for line in self.lines:
            name, colon, value = line.partition(b":")
            if colon:
                pairs.append((name.decode("latin1").lower(), value.decode("latin1").strip()))
        return pairs

    def header(self, wanted, last=False):
        """The first header with that name (or the last), or None."""
        found = [value for name, value in self.headers() if name == wanted]
        if not found:
            return None
        return found[-1] if last else found[0]


def read_request(wire):
    """The next request line and headers on the wire, or None when there is none."""
    while True:
        if not wire.buffer and not wire.fill():
            return None
        if wire.buffer.startswith(b"\r\n"):               # blank lines between requests are allowed
            wire.buffer = wire.buffer[2:]
            continue
        break
    raw = wire.until(b"\r\n\r\n")
    return Request(raw) if raw else None


def read_chunked(wire):
    """A chunked body. Returns (the bytes as they travelled, the body they carry), None if it never
    all arrived, or False if what arrived is not chunks."""
    travelled, carried = b"", b""
    while True:
        # a size is written in hexadecimal: anything else is refused as soon as it is seen
        while b"\r\n" not in wire.buffer:
            if wire.buffer.split(b";")[0].strip(b"0123456789abcdefABCDEF \t\r"):
                return False
            if not wire.fill():
                return None
        size_line = wire.until(b"\r\n")
        travelled += size_line
        try:
            size = int(size_line.split(b";")[0].strip() or b"x", 16)
        except ValueError:
            return False
        if size == 0:
            while True:                                   # trailers, up to the blank line
                trailer = wire.until(b"\r\n")
                if trailer is None:
                    return None
                travelled += trailer
                if trailer == b"\r\n":
                    return travelled, carried
        chunk = wire.exactly(size + 2)
        if chunk is None:
            return None
        travelled += chunk
        carried += chunk[:size]


def length_of(request):
    value = request.header("content-length")
    try:
        return max(0, int(value)) if value is not None else 0
    except ValueError:
        return None


def read_body(wire, request, rule):
    """Reads the body of a request by one of the rules and returns the bytes as they travelled,
    None if they never all arrived, or False if the request is refused. Sets request.body to
    what the body carries.

      cl        Content-Length says how long it is. Transfer-Encoding is not looked at.
      te        If the first Transfer-Encoding says chunked, it is chunked. Otherwise Content-Length.
      te-loose  The same, but the first Transfer-Encoding only has to mention chunked.
      te-last   The last Transfer-Encoding decides: chunked, or, if it says anything else, Content-Length.
      strict    Both headers at once, or either of them twice, is refused.

    A header counts when its name is written exactly, with nothing between it and the colon.
    """
    codings = [value.lower() for name, value in request.headers() if name == "transfer-encoding"]
    lengths = [value for name, value in request.headers() if name == "content-length"]
    if rule == "strict" and (len(codings) > 1 or len(lengths) > 1 or (codings and lengths) or (codings and codings[0] != "chunked")):
        return False
    chunked = False
    if rule in ("te", "strict") and codings:
        chunked = codings[0] == "chunked"
    elif rule == "te-loose" and codings:
        chunked = "chunked" in codings[0]
    elif rule == "te-last" and codings:
        chunked = codings[-1] == "chunked"
    if chunked:
        read = read_chunked(wire)
        if not read:
            return read                              # None: it never all came. False: those are not chunks
        travelled, request.body = read
        return travelled
    length = length_of(request)
    if length is None:
        return False
    travelled = wire.exactly(length) if length else b""
    if travelled is None:
        return None
    request.body = travelled
    return travelled
