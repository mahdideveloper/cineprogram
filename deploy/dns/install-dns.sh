#!/usr/bin/env bash
# Authoritative DNS for cineprogram.ir on this server (ns1/ns2.cineprogram.ir -> this IP).
# Runs CoreDNS in its own compose project "dns"; answers ONLY for cineprogram.ir (not an open resolver).
# Touches nothing of the other sites. Re-run after editing the zone to bump the serial.
set -euo pipefail
IP=${IP:-185.8.175.194}
DIR=/srv/dns
ip -4 addr | grep -q " $IP/" || { echo "IP $IP is not on this server's interfaces — stopping, nothing changed."; exit 1; }
if ss -lunH "sport = :53" | grep -q "$IP:53\|0.0.0.0:53\|\*:53"; then echo "Port 53 on $IP is already in use:"; ss -lunp "sport = :53"; exit 1; fi
mkdir -p "$DIR/zones"
SERIAL=$(date +%Y%m%d%H)
cat > "$DIR/zones/db.cineprogram.ir" <<ZONE
\$ORIGIN cineprogram.ir.
\$TTL 3600
@     IN SOA ns1.cineprogram.ir. hostmaster.cineprogram.ir. ( $SERIAL 3600 900 1209600 300 )
@     IN NS  ns1.cineprogram.ir.
@     IN NS  ns2.cineprogram.ir.
@     IN A   $IP
ns1   IN A   $IP
ns2   IN A   $IP
www   IN A   $IP
*     IN A   $IP
ZONE
cat > "$DIR/Corefile" <<CORE
cineprogram.ir {
    bind $IP
    file /zones/db.cineprogram.ir {
        reload 30s
    }
    errors
    log
}
CORE
cat > "$DIR/compose.yml" <<COMPOSE
name: dns
services:
  coredns:
    image: coredns/coredns:1.12.1
    restart: unless-stopped
    network_mode: host
    command: ["-conf", "/etc/coredns/Corefile"]
    volumes:
      - ./Corefile:/etc/coredns/Corefile:ro
      - ./zones:/zones:ro
    logging: { driver: json-file, options: { max-size: "10m", max-file: "3" } }
COMPOSE
if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then ufw allow 53/udp; ufw allow 53/tcp; fi
docker compose -f "$DIR/compose.yml" up -d
sleep 3
echo "--- test (should show $IP and the two NS):"
dig +short @"$IP" cineprogram.ir A; dig +short @"$IP" cineprogram.ir NS; dig +short @"$IP" www.cineprogram.ir A
