#!/usr/bin/env bash
set -euo pipefail
cd /mnt/c/Users/vravi/Downloads/Bodhini
mkdir -p "$HOME/bin"
cat > "$HOME/bin/docker" <<'EOF'
#!/usr/bin/env bash
exec "/mnt/c/Program Files/Docker/Docker/resources/bin/docker.exe" "$@"
EOF
chmod +x "$HOME/bin/docker"
export PATH="$HOME/bin:$PATH"
hash -r
exec ./vendor/bin/sail "$@"
