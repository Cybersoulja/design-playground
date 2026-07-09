#!/bin/bash
# Quick setup script for design-playground template
# Usage: ./setup.sh

set -e

echo "🎨 Design Playground — Quick Setup"
echo "=================================="
echo ""

# Check if wrangler is installed
if ! command -v wrangler &> /dev/null; then
    echo "❌ wrangler not found. Install with:"
    echo "   npm install -g @cloudflare/wrangler"
    exit 1
fi

# Login to Cloudflare
echo "1️⃣  Logging in to Cloudflare..."
wrangler login

# Create KV namespaces
echo ""
echo "2️⃣  Creating KV namespaces..."
echo ""

PROD_OUTPUT=$(wrangler kv:namespace create CONFIGS 2>&1 || true)
PROD_ID=$(echo "$PROD_OUTPUT" | grep -oP "id = \K[a-f0-9]+")

PREVIEW_OUTPUT=$(wrangler kv:namespace create CONFIGS --preview 2>&1 || true)
PREVIEW_ID=$(echo "$PREVIEW_OUTPUT" | grep -oP "id = \K[a-f0-9]+")

if [ -z "$PROD_ID" ] || [ -z "$PREVIEW_ID" ]; then
    echo "❌ Failed to create KV namespaces"
    echo "   Try manually with:"
    echo "   wrangler kv:namespace create CONFIGS"
    echo "   wrangler kv:namespace create CONFIGS --preview"
    exit 1
fi

echo "   Production ID: $PROD_ID"
echo "   Preview ID:   $PREVIEW_ID"

# Update wrangler.toml
echo ""
echo "3️⃣  Updating wrangler.toml..."
sed -i.bak "s/REPLACE_WITH_PRODUCTION_KV_ID/$PROD_ID/g" wrangler.toml
sed -i.bak "s/REPLACE_WITH_PREVIEW_KV_ID/$PREVIEW_ID/g" wrangler.toml
rm -f wrangler.toml.bak

echo ""
echo "✅ Setup complete!"
echo ""
echo "Next steps:"
echo "  1. Test locally:  wrangler pages dev ."
echo "  2. Deploy:        wrangler pages deploy ."
echo ""
echo "Visit http://localhost:8787 to test"
