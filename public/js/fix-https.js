// Fix for mixed content issues - force HTTPS URLs
(function() {
    // Override fetch to ensure HTTPS URLs
    const originalFetch = window.fetch;
    window.fetch = function(url, options) {
        if (typeof url === 'string' && window.location.protocol === 'https:' && url.startsWith('http:')) {
            url = url.replace('http:', 'https:');
        }
        return originalFetch.call(this, url, options);
    };
})(); 