/**
 * ConversationSearchManager
 *
 * Handles all search functionality for conversations including:
 * - Backend API search
 * - Search history management
 * - Search suggestions
 * - Search result ranking and display
 *
 * @version 2.0 - Backend-only search (removed client-side search)
 */
class ConversationSearchManager {
    constructor(conversationManager) {
        // Reference to main conversation manager
        this.conversationManager = conversationManager;

        // Search state
        this.searchTimeout = null;
        this.isSearching = false;
        this.currentSearchQuery = '';
        this.searchMatchingIds = [];

        // Search history
        this.searchHistoryTimeout = null;
        this.searchHistory = this.loadSearchHistory();

        // Initialize event listeners
        this.initializeEventListeners();
    }

    /**
     * Initialize search-related event listeners
     */
    initializeEventListeners() {
        const searchInput = document.getElementById('searchConversations');
        if (!searchInput) return;

        // Search input event
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value;
            this.performSearch(query);
            this.showSearchSuggestions(query);
        });

        // Show suggestions on focus
        searchInput.addEventListener('focus', () => {
            this.showSearchSuggestions(searchInput.value);
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-container')) {
                this.hideSearchSuggestions();
            }
        });

        // Clear history button
        document.getElementById('clearSearchHistory')?.addEventListener('click', (e) => {
            e.stopPropagation();
            this.clearSearchHistory();
        });

        // Close suggestions button
        document.getElementById('closeSearchSuggestions')?.addEventListener('click', (e) => {
            e.stopPropagation();
            this.hideSearchSuggestions();
        });
    }

    /**
     * Main search entry point - called when user types in search box
     */
    performSearch(query) {
        // Clear previous timeout
        clearTimeout(this.searchTimeout);

        // Store current query
        this.currentSearchQuery = query;

        // If query is empty or too short (trimmed), reset everything
        if (!query || query.trim().length < 3) {
            this.resetSearch();
            return;
        }

        // Show searching indicator immediately
        this.showSearchingIndicator(query);

        // Backend search with debounce (wait for user to stop typing)
        this.searchTimeout = setTimeout(() => {
            this.performBackendSearch(query);
        }, 400); // 400ms debounce for smooth typing
    }

    /**
     * Perform backend search via API
     */
    async performBackendSearch(query) {
        if (this.isSearching) {
            console.log('⏳ Search already in progress, skipping...');
            return;
        }

        // Check if query still matches (user might have changed it)
        if (query !== this.currentSearchQuery) {
            console.log('❌ Query changed, skipping search');
            return;
        }

        this.isSearching = true;
        console.log('🔍 Backend search starting for:', query);

        try {
            // Search within current channel only
            const channelId = this.conversationManager.currentChannel || 0;
            const url = `/conversations/api/search?q=${encodeURIComponent(query)}&channel_id=${channelId}`;
            console.log(`🔍 Searching in channel: ${channelId === 0 ? 'All channels' : channelId}`);

            const response = await fetch(url);
            const data = await response.json();

            // Check if query still matches after async operation
            if (query !== this.currentSearchQuery) {
                console.log('❌ Query changed during search, discarding results');
                return;
            }

            if (data.success) {
                console.log(`✅ Backend search: ${data.count} conversations found`);
                this.displaySearchResults(data.results, query);
            } else {
                console.error('Backend search failed:', data.message);
                this.showSearchError(query);
            }
        } catch (error) {
            console.error('❌ Backend search error:', error);
            this.showSearchError(query);
        } finally {
            this.isSearching = false;
        }
    }

    /**
     * Display search results from backend
     */
    displaySearchResults(results, query) {
        console.log(`🔍 Displaying ${results.length} search results`);

        // Reset search matching IDs
        this.searchMatchingIds = [];
        let notFoundInChannel = 0;

        // Collect IDs of conversations that match and exist in current channel
        results.forEach(result => {
            const conversationExists = this.conversationManager.allConversations &&
                this.conversationManager.allConversations.find(c => c.id === result.conversation_id);

            if (conversationExists) {
                this.searchMatchingIds.push(result.conversation_id);

                // Update conversation with search metadata
                const conversationItem = document.querySelector(`[data-conversation-id="${result.conversation_id}"]`);
                if (conversationItem) {
                    conversationItem.setAttribute('data-relevance-score', result.relevance_score || 0);
                    // Add indicator showing match details
                    if (result.matched_messages && result.matched_messages.length > 0) {
                        this.addSearchMatchIndicator(conversationItem, result.matched_messages);
                    }
                }
            } else {
                notFoundInChannel++;
            }
        });

        console.log(`📊 Search results: ${this.searchMatchingIds.length} in current channel${notFoundInChannel > 0 ? `, ${notFoundInChannel} in other channels` : ''}`);

        // Save to search history
        this.addToSearchHistory(query, this.searchMatchingIds.length);

        // Re-render conversations to show only matching results
        this.conversationManager.renderConversations();

        // Rank results by relevance
        this.rankSearchResults(query);

        // Update search indicator
        this.updateSearchIndicator(query, notFoundInChannel);

        // Update filter counts
        this.conversationManager.updateFilterCounts();
    }

    /**
     * Rank and sort search results by relevance
     */
    rankSearchResults(query) {
        const container = document.getElementById('conversationsContainer');
        if (!container) return;

        const q = query.toLowerCase();

        // Get all visible conversation items
        const items = Array.from(document.querySelectorAll('.conversation-item'))
            .filter(item => item.style.display !== 'none');

        if (items.length === 0) return;

        // Calculate relevance score for each item
        items.forEach(item => {
            let score = 0;

            // Get conversation data
            const conversationId = item.getAttribute('data-conversation-id');
            const conversation = this.conversationManager.allConversations.find(c => c.id == conversationId);

            // Extract searchable fields
            const name = item.querySelector('.conversation-name')?.textContent.toLowerCase() || '';
            const preview = item.querySelector('.conversation-preview')?.textContent.toLowerCase() || '';
            const email = conversation?.contact?.email?.toLowerCase() || '';
            const phone = conversation?.contact?.phone?.toLowerCase() || '';

            // Get tags and labels
            const tags = Array.from(item.querySelectorAll('.conversation-tag-name'))
                .map(t => t.textContent.toLowerCase());
            const labels = Array.from(item.querySelectorAll('.label-name'))
                .map(l => l.textContent.toLowerCase());

            // SCORING ALGORITHM

            // 1. EXACT MATCH in name (100 points)
            if (name === q) {
                score += 100;
            } else if (name.startsWith(q)) {
                // Name starts with query (80 points)
                score += 80;
            } else if (name.includes(q)) {
                // Name contains query (50 points)
                score += 50;
            }

            // 2. MATCH in tags (40 points per tag)
            tags.forEach(tag => {
                if (tag === q) score += 40;
                else if (tag.includes(q)) score += 30;
            });

            // 3. MATCH in labels (40 points per label)
            labels.forEach(label => {
                if (label === q) score += 40;
                else if (label.includes(q)) score += 30;
            });

            // 4. MATCH in email (35 points)
            if (email.includes(q)) {
                score += 35;
            }

            // 5. MATCH in phone (35 points)
            if (phone.includes(q)) {
                score += 35;
            }

            // 6. MATCH in preview (20 points)
            if (preview.includes(q)) {
                score += 20;
            }

            // 7. SERVER relevance score from full-text search (0-10 points)
            const serverRelevance = parseFloat(item.getAttribute('data-relevance-score') || 0);
            score += Math.min(serverRelevance * 2, 10); // Cap at 10 points

            // 8. RECENT ACTIVITY bonus (0-5 points based on recency)
            if (conversation?.last_activity_at) {
                const hoursSinceActivity = (Date.now() - new Date(conversation.last_activity_at).getTime()) / (1000 * 60 * 60);
                if (hoursSinceActivity < 1) score += 5;
                else if (hoursSinceActivity < 24) score += 3;
                else if (hoursSinceActivity < 168) score += 1; // Within a week
            }

            // Store calculated score
            item.setAttribute('data-search-score', score);
        });

        // Sort items by score (highest first)
        items.sort((a, b) => {
            const scoreA = parseFloat(a.getAttribute('data-search-score') || 0);
            const scoreB = parseFloat(b.getAttribute('data-search-score') || 0);
            return scoreB - scoreA; // Descending order
        });

        // Re-append items in sorted order
        items.forEach(item => {
            container.appendChild(item);
        });

        console.log(`🎯 Ranked ${items.length} search results by relevance`);
    }

    /**
     * Add search match indicator badge to show where match was found
     */
    addSearchMatchIndicator(conversationItem, matchedMessages) {
        const detailsDiv = conversationItem.querySelector('.conversation-details');
        if (!detailsDiv) return;

        // Remove existing indicator
        const existingIndicator = detailsDiv.querySelector('.deep-search-indicator');
        if (existingIndicator) {
            existingIndicator.remove();
        }

        // Create new indicator
        const indicator = document.createElement('div');
        indicator.className = 'deep-search-indicator';
        indicator.innerHTML = `
            <i class="mdi mdi-message-text-outline"></i>
            <span>Found in ${matchedMessages.length} message${matchedMessages.length > 1 ? 's' : ''}</span>
        `;

        // Add tooltip with message snippets (strip HTML tags)
        if (matchedMessages.length > 0) {
            const snippets = matchedMessages.slice(0, 2).map(msg => {
                // Strip HTML tags (like <mark>) from snippet for clean tooltip
                const cleanSnippet = this.stripHtmlTags(msg.snippet);
                return `${msg.sender_name}: ${cleanSnippet}`;
            }).join('\n');
            indicator.title = snippets;
        }

        detailsDiv.appendChild(indicator);
    }

    /**
     * Strip HTML tags from text
     */
    stripHtmlTags(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || '';
    }

    /**
     * Show searching indicator while search is in progress
     */
    showSearchingIndicator(query) {
        const container = document.getElementById('conversationsContainer');
        if (!container) return;

        // Remove existing indicator
        this.removeSearchIndicator();

        // Create new indicator
        const indicator = document.createElement('div');
        indicator.className = 'search-status-indicator';
        indicator.innerHTML = `
            <div class="p-2 bg-light border-bottom">
                <span>
                    <i class="mdi mdi-loading mdi-spin"></i>
                    Searching for "${this.escapeHtml(query)}"...
                </span>
            </div>
        `;

        container.insertBefore(indicator, container.firstChild);
    }

    /**
     * Update search indicator with results
     */
    updateSearchIndicator(query, notFoundInChannel = 0) {
        const container = document.getElementById('conversationsContainer');
        if (!container) return;

        // Remove existing indicator
        this.removeSearchIndicator();

        const totalMatches = this.searchMatchingIds.length;

        // Create indicator
        const indicator = document.createElement('div');
        indicator.className = 'search-status-indicator';
        indicator.innerHTML = `
            <div class="p-2 bg-light border-bottom">
                <span>
                    <i class="mdi mdi-magnify"></i>
                    <strong>${totalMatches}</strong> result${totalMatches !== 1 ? 's' : ''} for "${this.escapeHtml(query)}"
                    ${notFoundInChannel > 0 ? ` <small class="text-muted">(${notFoundInChannel} in other channels)</small>` : ''}
                </span>
            </div>
        `;

        container.insertBefore(indicator, container.firstChild);
    }

    /**
     * Show search error
     */
    showSearchError(query) {
        const container = document.getElementById('conversationsContainer');
        if (!container) return;

        // Remove existing indicator
        this.removeSearchIndicator();

        // Create error indicator
        const indicator = document.createElement('div');
        indicator.className = 'search-status-indicator';
        indicator.innerHTML = `
            <div class="p-2 bg-light border-bottom text-danger">
                <span>
                    <i class="mdi mdi-alert-circle"></i>
                    Search failed for "${this.escapeHtml(query)}". Please try again.
                </span>
            </div>
        `;

        container.insertBefore(indicator, container.firstChild);
    }

    /**
     * Remove search indicator (DRY helper)
     */
    removeSearchIndicator() {
        const existing = document.querySelector('.search-status-indicator');
        if (existing) existing.remove();
    }

    /**
     * Remove all search match indicators from conversations (DRY helper)
     */
    removeAllSearchMatchIndicators() {
        document.querySelectorAll('.deep-search-indicator').forEach(el => el.remove());
    }

    /**
     * Reset search to show all conversations
     */
    resetSearch() {
        console.log('🔄 Resetting search');

        // Clear search state
        this.currentSearchQuery = '';
        this.searchMatchingIds = [];

        // Clear all timeouts
        clearTimeout(this.searchTimeout);
        clearTimeout(this.searchHistoryTimeout);

        // Reset search flag
        this.isSearching = false;

        // Remove search indicators
        this.removeSearchIndicator();
        this.removeAllSearchMatchIndicators();

        // Re-render to show all conversations
        this.conversationManager.renderConversations();

        // Update filter counts to show full counts
        this.conversationManager.updateFilterCounts();
    }

    /**
     * Clear search completely (input + results + query)
     */
    clearSearch() {
        console.log('🧹 Clearing search completely');

        // Clear search input field
        const searchInput = document.getElementById('searchConversations');
        if (searchInput) {
            searchInput.value = '';
        }

        // Delegate to resetSearch for the rest
        this.resetSearch();
    }

    // ============================================
    // SEARCH HISTORY METHODS
    // ============================================

    /**
     * Load search history from localStorage
     */
    loadSearchHistory() {
        try {
            const history = localStorage.getItem('search_history');
            return history ? JSON.parse(history) : [];
        } catch (e) {
            console.error('Error loading search history:', e);
            return [];
        }
    }

    /**
     * Save search history to localStorage
     */
    saveSearchHistory() {
        try {
            localStorage.setItem('search_history', JSON.stringify(this.searchHistory));
        } catch (e) {
            console.error('Error saving search history:', e);
        }
    }

    /**
     * Add query to search history
     */
    addToSearchHistory(query, resultsCount = 0) {
        if (!query || query.trim().length < 3) return;

        // Normalize query: trim whitespace and convert to lowercase for comparison
        const normalizedQuery = query.trim();
        if (normalizedQuery.length < 3) return;

        // Remove if already exists (case-insensitive, trimmed comparison)
        this.searchHistory = this.searchHistory.filter(item =>
            item.query.trim().toLowerCase() !== normalizedQuery.toLowerCase()
        );

        // Add to beginning (store the normalized query)
        this.searchHistory.unshift({
            query: normalizedQuery,
            count: resultsCount,
            timestamp: Date.now()
        });

        // Keep only last 5 searches
        this.searchHistory = this.searchHistory.slice(0, 5);

        this.saveSearchHistory();
    }

    /**
     * Add to search history with debounce
     */
    addToSearchHistoryDebounced(query, resultsCount = 0) {
        // Clear any existing timeout
        if (this.searchHistoryTimeout) {
            clearTimeout(this.searchHistoryTimeout);
        }

        // Set new timeout to save after 1.5 seconds of inactivity
        this.searchHistoryTimeout = setTimeout(() => {
            this.addToSearchHistory(query, resultsCount);
        }, 1500);
    }

    /**
     * Clear all search history
     */
    clearSearchHistory() {
        this.searchHistory = [];
        this.saveSearchHistory();
        this.hideSearchSuggestions();
    }

    // ============================================
    // SEARCH SUGGESTIONS METHODS
    // ============================================

    /**
     * Show search suggestions dropdown
     */
    showSearchSuggestions(currentQuery = '') {
        const dropdown = document.getElementById('searchSuggestions');
        const list = document.getElementById('searchSuggestionsList');

        if (!dropdown || !list) return;

        let filteredHistory = this.searchHistory;
        if (currentQuery && currentQuery.trim().length >= 3) {
            filteredHistory = this.searchHistory.filter(item =>
                item.query.toLowerCase().includes(currentQuery.toLowerCase())
            );
        }

        // Don't show dropdown if there's no search history
        if (filteredHistory.length === 0) {
            dropdown.style.display = 'none';
            return;
        }

        // Display the search history
        list.innerHTML = filteredHistory.map(item => `
            <div class="search-suggestion-item" data-query="${this.escapeHtml(item.query)}">
                <i class="mdi mdi-clock-outline"></i>
                <span class="search-suggestion-text">${this.escapeHtml(item.query)}</span>
            </div>
        `).join('');

        list.querySelectorAll('.search-suggestion-item').forEach(item => {
            item.addEventListener('click', () => {
                const query = item.getAttribute('data-query');
                document.getElementById('searchConversations').value = query;
                this.performSearch(query);
                this.hideSearchSuggestions();
            });
        });

        dropdown.style.display = 'block';
    }

    /**
     * Hide search suggestions dropdown
     */
    hideSearchSuggestions() {
        const dropdown = document.getElementById('searchSuggestions');
        if (dropdown) {
            dropdown.style.display = 'none';
        }
    }

    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    /**
     * Check if search is currently active
     */
    isSearchActive() {
        return this.currentSearchQuery && this.currentSearchQuery.trim().length >= 3;
    }

    /**
     * Get current search matching IDs
     */
    getSearchMatchingIds() {
        return this.searchMatchingIds;
    }

    /**
     * Get current search query
     */
    getCurrentQuery() {
        return this.currentSearchQuery;
    }
}

// Make it available globally
window.ConversationSearchManager = ConversationSearchManager;

