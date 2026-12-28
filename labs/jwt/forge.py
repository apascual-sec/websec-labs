#!/usr/bin/env python3
"""forge.py: build a JSON Web Token by hand. Standard library only (RS256 is signed by openssl).

  forge.py none  '{"sub":"me","role":"staff"}'                        no signature, alg none
  forge.py none  CLAIMS --alg-name NoNe                               the same, spelled another way
  forge.py hs256 CLAIMS --key sunshine                                HMAC with a secret
  forge.py hs256 CLAIMS --key '' --header '{"kid":"../../dev/null"}'  empty secret, extra header fields
  forge.py hs256 CLAIMS --keyfile public.pem                          HMAC with the bytes of a file
  forge.py rs256 CLAIMS --pem mine.pem --jwk                          RSA, with your public key in the header
  forge.py rs256 CLAIMS --pem mine.pem --header '{"kid":"mine","jku":"http://localhost:8191/jwks.json"}'
  forge.py jwks --pem mine.pem --kid mine                             a key set (JWKS) for your key
  forge.py read TOKEN                                                 decode header and claims

A key of your own:  openssl genrsa -out mine.pem 2048
"""
import argparse
import base64
import hashlib
import hmac
import json
import subprocess
import sys


def b64u(data):
    return base64.urlsafe_b64encode(data).rstrip(b"=").decode()


def b64u_json(value):
    return b64u(json.dumps(value, separators=(",", ":")).encode())


def jwk(pem, kid):
    out = subprocess.run(["openssl", "rsa", "-in", pem, "-noout", "-modulus"], capture_output=True, text=True, check=True).stdout
    return {"kty": "RSA", "kid": kid, "use": "sig", "alg": "RS256", "e": "AQAB", "n": b64u(bytes.fromhex(out.split("=")[1].strip()))}


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("alg", choices=["none", "hs256", "rs256", "jwks", "read"])
    parser.add_argument("claims", nargs="?", default="{}", help="the claims as JSON (or the token, for read)")
    parser.add_argument("--key", default="", help="HMAC secret, as text")
    parser.add_argument("--keyfile", help="HMAC secret: the exact bytes of this file")
    parser.add_argument("--pem", help="your RSA private key")
    parser.add_argument("--kid", default="mine", help="key id used with --jwk and jwks")
    parser.add_argument("--header", default="{}", help="extra header fields, as JSON")
    parser.add_argument("--jwk", action="store_true", help="embed your public key in the header")
    parser.add_argument("--alg-name", help="write this in the alg field instead of the usual name")
    args = parser.parse_args()

    if args.alg == "read":
        for part in args.claims.split(".")[:2]:
            print(json.dumps(json.loads(base64.urlsafe_b64decode(part + "=" * (-len(part) % 4))), indent=2))
        return
    if args.alg == "jwks":
        print(json.dumps({"keys": [jwk(args.pem, args.kid)]}))
        return

    header = {"alg": args.alg_name or {"none": "none", "hs256": "HS256", "rs256": "RS256"}[args.alg], "typ": "JWT"}
    header.update(json.loads(args.header))
    if args.jwk:
        header["jwk"] = jwk(args.pem, args.kid)
    signed = b64u_json(header) + "." + b64u_json(json.loads(args.claims))
    if args.alg == "none":
        signature = b""
    elif args.alg == "hs256":
        key = open(args.keyfile, "rb").read() if args.keyfile else args.key.encode()
        signature = hmac.new(key, signed.encode(), hashlib.sha256).digest()
    else:
        signature = subprocess.run(["openssl", "dgst", "-sha256", "-sign", args.pem], input=signed.encode(), capture_output=True, check=True).stdout
    print(signed + "." + b64u(signature))


if __name__ == "__main__":
    sys.exit(main())
