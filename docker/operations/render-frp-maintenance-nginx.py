#!/usr/bin/env python3
"""Render the two Nginx includes for the OJ maintenance page on the public host."""

from argparse import ArgumentParser
from hashlib import sha256
from http.client import HTTPConnection
from pathlib import Path


# FRP 0.69.1 HTTP response when no route exists. Pin the whole body so that
# an application 404 cannot be mistaken for a missing FRP route.
DEFAULT_BODY_SHA256 = "967e369d3be4fab5eb1229ec015b2923abf6bc81ebe3aaa662cb095cbec81023"


def nginx_string(text):
    if "$" in text or "\0" in text:
        raise ValueError("Nginx literals cannot contain variables or NUL bytes")
    value = '"' + text.replace("\\", "\\\\").replace('"', '\\"').replace("\n", "\\n") + '"'
    if len(value.encode("utf-8")) >= 4096:
        raise ValueError("An Nginx configuration token exceeds its parser limit")
    return value


def default_frp_body():
    connection = HTTPConnection("127.0.0.1", 8080, timeout=5)
    try:
        connection.request("GET", "/", headers={"Host": "oj-maintenance-inactive-route.invalid"})
        response = connection.getresponse()
        body = response.read(8192)
        if (response.status != 404 or response.getheader("Server") is not None
                or response.getheader("Content-Length") != str(len(body))
                or sha256(body).hexdigest() != DEFAULT_BODY_SHA256):
            raise RuntimeError("The FRP 404 fingerprint changed. Verify the upstream before deployment.")
        return body
    finally:
        connection.close()


def main():
    parser = ArgumentParser(description=__doc__)
    parser.add_argument("output", type=Path, help="Existing staging directory")
    args = parser.parse_args()
    page = Path(__file__).with_name("frp-maintenance.html").read_text(encoding="utf-8")
    if len(page.encode("utf-8")) > 8192:
        raise ValueError("The standalone maintenance page exceeds 8 KiB")
    default_body = default_frp_body()
    match = nginx_string(default_body.decode("utf-8"))
    # Each quoted configuration token must fit in the 4 KiB parser buffer.
    midpoint = len(page) // 2
    first = nginx_string(page[:midpoint])
    second = nginx_string(page[midpoint:])

    (args.output / "hnieoj-frp-maintenance-map.conf").write_text(
        '# Generated for the HNIE OJ HTTPS proxy location.\n'
        'map "$host:$upstream_status:$upstream_http_content_length:$upstream_http_server" $hnieoj_frp_default_404 {\n'
        '    default "";\n'
        f'    "hnieacm.com:404:{len(default_body)}:" {match};\n'
        f'    "www.hnieacm.com:404:{len(default_body)}:" {match};\n'
        '}\n\n'
        'map $hnieoj_frp_default_404 $hnieoj_frp_maintenance_cache_control {\n'
        '    "" "";\n'
        '    default "no-store";\n'
        '}\n\n'
        'map "" $hnieoj_frp_maintenance_first {\n'
        f'    default {first};\n'
        '}\n\n'
        'map "" $hnieoj_frp_maintenance_second {\n'
        f'    default {second};\n'
        '}\n',
        encoding="utf-8",
    )
    (args.output / "hnieoj-frp-maintenance.conf").write_text(
        '# Include only in the OJ location that proxies to the FRP HTTP listener.\n'
        'sub_filter $hnieoj_frp_default_404 "${hnieoj_frp_maintenance_first}${hnieoj_frp_maintenance_second}";\n'
        'add_header Cache-Control $hnieoj_frp_maintenance_cache_control always;\n',
        encoding="utf-8",
    )


if __name__ == "__main__":
    main()
