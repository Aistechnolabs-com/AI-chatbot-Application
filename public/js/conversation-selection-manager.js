/**
 * ConversationSelectionManager
 * Manages multi-selection state for conversations with persistence
 * DRY, reusable component following single responsibility principle
 */
class ConversationSelectionManager {
    constructor() {
        this.selectedIds = new Set();
        this.selectionMode = false;
        this.storageKey = 'conversation_selections';
        this.onSelectionChangeCallback = null;

        // Restore previous selections from session storage
        this.restoreFromSession();
    }

    /**
     * Toggle selection for a conversation
     * @param {number} id - Conversation ID
     * @returns {boolean} New selection state
     */
    toggleSelection(id) {
        if (this.selectedIds.has(id)) {
            this.selectedIds.delete(id);
        } else {
            this.selectedIds.add(id);
        }

        this.persistToSession();
        this.triggerCallback();
        return this.selectedIds.has(id);
    }

    /**
     * Select all conversations by IDs
     * @param {Array<number>} ids - Array of conversation IDs
     */
    selectAll(ids) {
        ids.forEach(id => this.selectedIds.add(id));
        this.persistToSession();
        this.triggerCallback();
    }

    /**
     * Clear all selections
     */
    clearSelection() {
        this.selectedIds.clear();
        this.persistToSession();
        this.triggerCallback();
    }

    /**
     * Get all selected conversation IDs
     * @returns {Array<number>}
     */
    getSelectedIds() {
        return Array.from(this.selectedIds);
    }

    /**
     * Get count of selected conversations
     * @returns {number}
     */
    getSelectedCount() {
        return this.selectedIds.size;
    }

    /**
     * Check if a conversation is selected
     * @param {number} id - Conversation ID
     * @returns {boolean}
     */
    isSelected(id) {
        return this.selectedIds.has(id);
    }

    /**
     * Toggle selection mode (show/hide all checkboxes)
     * @param {boolean} enabled - Enable or disable selection mode
     */
    setSelectionMode(enabled) {
        this.selectionMode = enabled;
        if (!enabled) {
            this.clearSelection();
        }
        this.triggerCallback();
    }

    /**
     * Check if selection mode is active
     * @returns {boolean}
     */
    isSelectionMode() {
        return this.selectionMode;
    }

    /**
     * Persist selections to session storage
     */
    persistToSession() {
        try {
            const data = {
                selectedIds: this.getSelectedIds(),
                timestamp: Date.now()
            };
            sessionStorage.setItem(this.storageKey, JSON.stringify(data));
        } catch (e) {
            console.warn('Failed to persist selections:', e);
        }
    }

    /**
     * Restore selections from session storage
     */
    restoreFromSession() {
        try {
            const stored = sessionStorage.getItem(this.storageKey);
            if (stored) {
                const data = JSON.parse(stored);

                // Only restore if less than 1 hour old
                const oneHour = 60 * 60 * 1000;
                if (Date.now() - data.timestamp < oneHour) {
                    this.selectedIds = new Set(data.selectedIds);
                    if (this.selectedIds.size > 0) {
                        this.selectionMode = true;
                    }
                } else {
                    // Clear old data
                    sessionStorage.removeItem(this.storageKey);
                }
            }
        } catch (e) {
            console.warn('Failed to restore selections:', e);
        }
    }

    /**
     * Register callback for selection changes
     * @param {Function} callback - Called when selection changes
     */
    onSelectionChange(callback) {
        this.onSelectionChangeCallback = callback;
    }

    /**
     * Trigger the selection change callback
     */
    triggerCallback() {
        if (typeof this.onSelectionChangeCallback === 'function') {
            this.onSelectionChangeCallback({
                selectedIds: this.getSelectedIds(),
                count: this.getSelectedCount(),
                selectionMode: this.selectionMode
            });
        }
    }

    /**
     * Remove specific IDs from selection (useful after bulk action completes)
     * @param {Array<number>} ids - IDs to remove
     */
    removeFromSelection(ids) {
        ids.forEach(id => this.selectedIds.delete(id));
        this.persistToSession();
        this.triggerCallback();
    }

    /**
     * Check if any conversations are selected
     * @returns {boolean}
     */
    hasSelections() {
        return this.selectedIds.size > 0;
    }
}

// Export for use in modules or make globally available
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ConversationSelectionManager;
}
