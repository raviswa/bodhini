#!/usr/bin/env bash
set -euo pipefail
cd /mnt/c/Users/vravi/Downloads/Bodhini

# Sail does not quote SAIL_DOCKER_BINARY, so put a spaceless wrapper on PATH.
mkdir -p "$HOME/bin"
cat > "$HOME/bin/docker" <<'EOF'
#!/usr/bin/env bash
exec "/mnt/c/Program Files/Docker/Docker/resources/bin/docker.exe" "$@"
EOF
chmod +x "$HOME/bin/docker"
export PATH="$HOME/bin:$PATH"
hash -r

echo "Docker via: $(command -v docker)"
docker info >/dev/null
./vendor/bin/sail up -d
./vendor/bin/sail ps
