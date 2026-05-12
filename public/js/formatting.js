/**
 * Shared formatting utilities for WhatsApp-style text
 */

function decodeHtmlEntities(text) {
    if (!text) return '';
    // Use a regex to decode entities without stripping tags
    return text.replace(/&[#a-zA-Z0-9]+;/g, (entity) => {
        const textarea = document.createElement('textarea');
        textarea.innerHTML = entity;
        return textarea.value;
    });
}

function sanitizeHtml(html) {
    if (!html) return '';

    const temp = document.createElement('div');
    temp.innerHTML = html;

    const allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'a', 'small',
        'ul', 'ol', 'li', 'span', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'pre', 'code', 'hr', 'table', 'thead', 'tbody', 'tr', 'td', 'th'
    ];

    const allowedAttrs = ['title', 'target', 'rel', 'class', 'style', 'href'];

    function cleanNode(node) {
        if (node.nodeType === Node.TEXT_NODE) {
            return node.textContent;
        }

        if (node.nodeType === Node.ELEMENT_NODE) {
            const tagName = node.tagName.toLowerCase();

            if (!allowedTags.includes(tagName)) {
                return node.textContent;
            }

            let cleanHtml = `<${tagName}`;

            if (node.attributes) {
                for (let attr of node.attributes) {
                    if (allowedAttrs.includes(attr.name.toLowerCase())) {
                        if (attr.name.toLowerCase() === 'href') {
                            const href = attr.value.toLowerCase();
                            if (href.startsWith('javascript:') || href.startsWith('data:')) {
                                continue;
                            }
                        }
                        cleanHtml += ` ${attr.name}="${attr.value.replace(/"/g, '&quot;')}"`;
                    }
                }
            }

            if (tagName === 'a') {
                if (!node.hasAttribute('target')) {
                    cleanHtml += ' target="_blank"';
                }
                if (!node.hasAttribute('rel')) {
                    cleanHtml += ' rel="noopener noreferrer"';
                }
            }

            cleanHtml += '>';

            for (let child of node.childNodes) {
                cleanHtml += cleanNode(child);
            }

            if (!['br', 'hr', 'img'].includes(tagName)) {
                cleanHtml += `</${tagName}>`;
            }

            return cleanHtml;
        }

        return '';
    }

    let cleanedHtml = '';
    for (let child of temp.childNodes) {
        cleanedHtml += cleanNode(child);
    }

    return cleanedHtml;
}

function normalizeSignatureHtml(html) {
    if (!html) return '';

    const temp = document.createElement('div');
    temp.innerHTML = html;

    if (temp.querySelector('.periskope-signature')) {
        return temp.innerHTML;
    }

    const walker = document.createTreeWalker(temp, NodeFilter.SHOW_TEXT, null);
    let lastTextNode = null;
    let node;
    while ((node = walker.nextNode())) {
        if (node.textContent && node.textContent.trim()) {
            lastTextNode = node;
        }
    }
    if (!lastTextNode) return temp.innerHTML;

    const text = lastTextNode.textContent;
    const idx = text.lastIndexOf('--');
    if (idx === -1) return temp.innerHTML;

    const signature = text.slice(idx).trim();
    if (!/^--\s*\S/.test(signature)) return temp.innerHTML;

    const body = text.slice(0, idx).replace(/\s+$/, '');

    lastTextNode.textContent = body;

    const sig = document.createElement('span');
    sig.className = 'periskope-signature';
    sig.textContent = signature;

    const parent = lastTextNode.parentNode || temp;
    // Add a single break before the signature
    // parent.insertBefore(document.createElement('br'), lastTextNode.nextSibling);
    parent.insertBefore(sig, lastTextNode.nextSibling);

    return temp.innerHTML;
}

function parseFormattedText(text, hasFormatting = false, isOutgoing = false) {
    if (!text) return '';

    text = decodeHtmlEntities(text);

    if (hasFormatting || text.includes('*') || text.includes('_')) {
        // Bold: *text*
        text = text.replace(/\*(\S[^*]*?\S|\S)\*/g, '<strong>$1</strong>');
        // Italic: _text_
        text = text.replace(/_(\S[^_]*?\S|\S)_/g, '<em>$1</em>');
    }

    let sanitized = sanitizeHtml(text).trim();

    // Only normalize signature for outgoing messages
    if (isOutgoing) {
        sanitized = normalizeSignatureHtml(sanitized);
    }

    return sanitized.replace(/(<p><br><\/p>|<br>)+$/, '').trim();
}
