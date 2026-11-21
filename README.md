# websec-labs

A growing set of self-contained, local web-security practice modules — a visual **reference** plus
**intentionally vulnerable** mini-labs for each class of bug. Clone it, run a module with Docker,
and dump the flags by hand or with the helper scripts.

> ⚠️ **Everything here is intentionally vulnerable. Run it locally only (loopback).**
> Never expose any of it to a network.

## Modules

| Module | What it covers | Run |
|--------|----------------|-----|
| [`labs/SQLinjection`](labs/SQLinjection) | SQL injection — UNION / error / blind, multi-engine reference, helper scripts | `cd labs/SQLinjection && docker compose up --build` → http://127.0.0.1:8000 |
| [`labs/Lfi+PathTraversal+RCE`](labs/Lfi+PathTraversal+RCE) | File inclusion — path traversal, LFI/RFI, wrappers, log poisoning → RCE (8 labs) | `cd labs/Lfi+PathTraversal+RCE && docker compose up --build` → http://127.0.0.1:8001 |

Each module is independent: its own `docker-compose.yml`, its own reference page, its own
`SOLUTIONS.md`. Ports don't clash, so you can run both at once.

## Layout

```
websec-labs/
├── README.md
└── labs/
    ├── SQLinjection/          # SQL injection module
    └── Lfi+PathTraversal+RCE/ # File inclusion module
```

## Roadmap

One module per common web vulnerability, same shape each time (reference + interactive labs with
flags). More to come.

## Notes

For authorized testing and self-study only. Each module ships a `SOLUTIONS.md` with the flags and
intended payloads — try the labs first.
