#!/bin/bash

# PWA Icon Generator Script for AIS CRM
# This script generates all PWA icons and splash screens from your favicon

echo "🎨 PWA Icon Generator for AIS CRM"
echo "=================================="
echo ""

# Check if ImageMagick is installed
if ! command -v convert &> /dev/null; then
    echo "❌ Error: ImageMagick is not installed."
    echo "Install it with: sudo apt-get install imagemagick"
    exit 1
fi

# Set paths
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
LOGO_PATH="$SCRIPT_DIR/public/images/Logo01.png"
ICONS_DIR="$SCRIPT_DIR/public/images/icons"

# Check if logo exists
if [ ! -f "$LOGO_PATH" ]; then
    echo "❌ Error: Logo not found at $LOGO_PATH"
    exit 1
fi

echo "📍 Source logo: $LOGO_PATH"
echo "📁 Output directory: $ICONS_DIR"
echo ""

# Create icons directory if it doesn't exist
mkdir -p "$ICONS_DIR"

echo "🔄 Generating PWA icons..."

# Generate all PWA icon sizes
convert "$LOGO_PATH" -resize 72x72 -background none -gravity center -extent 72x72 "$ICONS_DIR/icon-72x72.png"
echo "  ✅ icon-72x72.png"

convert "$LOGO_PATH" -resize 96x96 -background none -gravity center -extent 96x96 "$ICONS_DIR/icon-96x96.png"
echo "  ✅ icon-96x96.png"

convert "$LOGO_PATH" -resize 128x128 -background none -gravity center -extent 128x128 "$ICONS_DIR/icon-128x128.png"
echo "  ✅ icon-128x128.png"

convert "$LOGO_PATH" -resize 144x144 -background none -gravity center -extent 144x144 "$ICONS_DIR/icon-144x144.png"
echo "  ✅ icon-144x144.png"

convert "$LOGO_PATH" -resize 152x152 -background none -gravity center -extent 152x152 "$ICONS_DIR/icon-152x152.png"
echo "  ✅ icon-152x152.png"

convert "$LOGO_PATH" -resize 192x192 -background none -gravity center -extent 192x192 "$ICONS_DIR/icon-192x192.png"
echo "  ✅ icon-192x192.png"

convert "$LOGO_PATH" -resize 384x384 -background none -gravity center -extent 384x384 "$ICONS_DIR/icon-384x384.png"
echo "  ✅ icon-384x384.png"

convert "$LOGO_PATH" -resize 512x512 -background none -gravity center -extent 512x512 "$ICONS_DIR/icon-512x512.png"
echo "  ✅ icon-512x512.png"

echo ""
echo "🔄 Generating iOS splash screens..."

# Generate all splash screen sizes
convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 640x1136 "$ICONS_DIR/splash-640x1136.png"
echo "  ✅ splash-640x1136.png (iPhone 5/SE)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 750x1334 "$ICONS_DIR/splash-750x1334.png"
echo "  ✅ splash-750x1334.png (iPhone 6/7/8)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 828x1792 "$ICONS_DIR/splash-828x1792.png"
echo "  ✅ splash-828x1792.png (iPhone XR/11)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1125x2436 "$ICONS_DIR/splash-1125x2436.png"
echo "  ✅ splash-1125x2436.png (iPhone X/XS/11 Pro)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1242x2208 "$ICONS_DIR/splash-1242x2208.png"
echo "  ✅ splash-1242x2208.png (iPhone 6+/7+/8+)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1242x2688 "$ICONS_DIR/splash-1242x2688.png"
echo "  ✅ splash-1242x2688.png (iPhone XS Max/11 Pro Max)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1536x2048 "$ICONS_DIR/splash-1536x2048.png"
echo "  ✅ splash-1536x2048.png (iPad Mini/Air)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1668x2224 "$ICONS_DIR/splash-1668x2224.png"
echo "  ✅ splash-1668x2224.png (iPad 10.5)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 1668x2388 "$ICONS_DIR/splash-1668x2388.png"
echo "  ✅ splash-1668x2388.png (iPad Pro 11)"

convert "$LOGO_PATH" -resize 512x512 -background white -gravity center -extent 2048x2732 "$ICONS_DIR/splash-2048x2732.png"
echo "  ✅ splash-2048x2732.png (iPad Pro 12.9)"

echo ""
echo "🧹 Clearing Laravel cache..."
cd "$SCRIPT_DIR"
php artisan cache:clear > /dev/null 2>&1
php artisan config:clear > /dev/null 2>&1
echo "  ✅ Cache cleared"

echo ""
echo "✅ All PWA icons and splash screens generated successfully!"
echo ""
echo "📊 Summary:"
echo "  • 8 PWA icons created (72x72 to 512x512)"
echo "  • 10 iOS splash screens created"
echo "  • Cache cleared"
echo ""
echo "🎉 Your PWA is ready to use with your custom Logo01.png!"

