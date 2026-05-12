/**
 * Conversation Filters Manager
 * Handles all advanced filtering functionality for conversations
 * @version 1.0.0
 */

class ConversationFilters {
    constructor() {
        this.state = {
            tags: [],
            labels: [],
            agents: [],
            dateRange: null,
            dateFieldType: 'last_activity', // NEW: Which date field to filter by
            dateFrom: null,
            dateTo: null,
            noResponse24h: false,
            channels: [],
            aiConversation: null,
            aiFollowup: null
        };

        this.elements = {
            sidebar: null,
            overlay: null,
            filterBtn: null,
            badge: null,
            tagsContainer: null,
            labelsContainer: null,
            agentsContainer: null,
            activeSummary: null,
            activeList: null
        };

        this.callbacks = {
            onApply: null,
            onClear: null
        };

        this.init();
    }

    /**
     * Initialize the filter manager
     */
    init() {
        // Wait for DOM if needed
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.cacheElements();
                this.bindEvents();
                this.loadInitialData();
            });
        } else {
            this.cacheElements();
            this.bindEvents();
            this.loadInitialData();
        }
    }

    /**
     * Cache DOM elements
     */
    cacheElements() {
        this.elements.sidebar = document.getElementById('filterSidebar');
        this.elements.overlay = document.getElementById('filterSidebarOverlay');
        this.elements.filterBtn = document.getElementById('filterToggleBtn');
        this.elements.badge = document.getElementById('filterBadge');
        this.elements.tagsContainer = document.getElementById('tagsFilterList');
        this.elements.labelsContainer = document.getElementById('labelsFilterList');
        this.elements.agentsContainer = document.getElementById('agentsFilterList');
        this.elements.activeSummary = document.getElementById('activeFiltersSummary');
        this.elements.activeList = document.getElementById('activeFiltersList');
    }

    /**
     * Bind event listeners
     */
    bindEvents() {
        // Filter button click
        this.elements.filterBtn?.addEventListener('click', () => this.open());

        // Overlay click to close
        this.elements.overlay?.addEventListener('click', () => this.close());

        // Date filter change
        document.querySelectorAll('input[name="dateFilter"]').forEach(radio => {
            radio.addEventListener('change', (e) => this.handleDateFilterChange(e));
        });

        // AI filter exclusive checkboxes
        this.bindExclusiveCheckboxes('ai-conversation-on', 'ai-conversation-off');
        this.bindExclusiveCheckboxes('ai-followup-on', 'ai-followup-off');

        // Channel checkboxes
        ['whatsapp', 'telegram', 'instagram', 'facebook'].forEach(channel => {
            const checkbox = document.getElementById(`channel-${channel}`);
            checkbox?.addEventListener('change', (e) => {
                this.handleChannelChange(channel, e.target.checked);
            });
        });

        // No response checkbox
        document.getElementById('no-response-24h')?.addEventListener('change', (e) => {
            this.state.noResponse24h = e.target.checked;
        });

        // Date field type selector
        document.getElementById('dateFieldType')?.addEventListener('change', (e) => {
            this.handleDateFieldTypeChange(e.target.value);
        });
    }

    /**
     * Bind exclusive checkboxes (only one can be checked) and update state
     */
    bindExclusiveCheckboxes(id1, id2) {
        const cb1 = document.getElementById(id1);
        const cb2 = document.getElementById(id2);

        cb1?.addEventListener('change', (e) => {
            if (e.target.checked) {
                cb2.checked = false;
            }
            this.updateAIState();
        });

        cb2?.addEventListener('change', (e) => {
            if (e.target.checked) {
                cb1.checked = false;
            }
            this.updateAIState();
        });
    }

    /**
     * Update AI filter state based on current checkbox values
     */
    updateAIState() {
        // Update AI Conversation state
        if (document.getElementById('ai-conversation-on')?.checked) {
            this.state.aiConversation = 'on';
        } else if (document.getElementById('ai-conversation-off')?.checked) {
            this.state.aiConversation = 'off';
        } else {
            this.state.aiConversation = null;
        }

        // Update AI Followup state
        if (document.getElementById('ai-followup-on')?.checked) {
            this.state.aiFollowup = 'on';
        } else if (document.getElementById('ai-followup-off')?.checked) {
            this.state.aiFollowup = 'off';
        } else {
            this.state.aiFollowup = null;
        }
    }

    /**
     * Handle date field type change
     */
    handleDateFieldTypeChange(fieldType) {
        this.state.dateFieldType = fieldType;
        
        // Update description text
        const descriptions = {
            'last_activity': 'Filter by when the conversation was last active',
            'created': 'Filter by when the conversation was first created',
            'last_message': 'Filter by the date of the last message (from anyone)',
            'last_client_message': 'Filter by when the client last sent a message',
            'last_our_message': 'Filter by when we last sent a message'
        };
        
        const descElement = document.getElementById('dateFieldDescription');
        if (descElement) {
            descElement.textContent = descriptions[fieldType] || '';
        }
    }

    /**
     * Load initial filter data
     */
    loadInitialData() {
        // Load all filter data in parallel using jQuery AJAX
        this.loadTags();
        this.loadLabels();
        this.loadAgents();
    }

    /**
     * Open filter sidebar
     */
    open() {
        this.elements.sidebar?.classList.add('show');
        this.elements.overlay?.classList.add('show');
        this.restoreState();
    }

    /**
     * Close filter sidebar
     */
    close() {
        this.elements.sidebar?.classList.remove('show');
        this.elements.overlay?.classList.remove('show');
    }

    /**
     * Toggle filter section
     */
    toggleSection(sectionName) {
        const content = document.getElementById(`filter-${sectionName}`);
        const header = content?.previousElementSibling;

        if (content) {
            content.classList.toggle('collapsed');
            header?.classList.toggle('collapsed');
        }
    }

    /**
     * Load tags from API using jQuery AJAX
     */
    loadTags() {
        if (!this.elements.tagsContainer) return;

        this.elements.tagsContainer.innerHTML = this.getLoadingHTML();

        $.ajax({
            url: '/conversations/api/tags',
            method: 'GET',
            dataType: 'json',
            success: (data) => {
                if (data.success && data.tags && data.tags.length > 0) {
                    this.elements.tagsContainer.innerHTML = data.tags.map(tag => `
                        <div class="filter-tag-item">
                            <input type="checkbox" id="filter-tag-${tag.id}" value="${tag.id}" onchange="conversationFilters.handleTagChange(${tag.id}, this.checked)">
                            <div class="filter-tag-color" style="background-color: ${tag.color};"></div>
                            <label for="filter-tag-${tag.id}">${this.escapeHtml(tag.name)}</label>
                        </div>
                    `).join('');
                } else {
                    this.elements.tagsContainer.innerHTML = this.getEmptyHTML('No tags available');
                }
            },
            error: (xhr, status, error) => {
                console.error('Error loading tags:', error);
                this.elements.tagsContainer.innerHTML = this.getErrorHTML('Error loading tags');
            }
        });
    }

    /**
     * Load labels from API using jQuery AJAX
     */
    loadLabels() {
        if (!this.elements.labelsContainer) return;

        this.elements.labelsContainer.innerHTML = this.getLoadingHTML();

        $.ajax({
            url: '/crm/labels/api/for-conversation',
            method: 'GET',
            dataType: 'json',
            success: (data) => {
                if (data.success && data.available_labels && data.available_labels.length > 0) {
                    this.elements.labelsContainer.innerHTML = data.available_labels.map(label => `
                        <div class="filter-label-item">
                            <input type="checkbox" id="filter-label-${label.id}" value="${label.id}" onchange="conversationFilters.handleLabelChange(${label.id}, this.checked)">
                            <div class="filter-label-color" style="background-color: ${label.color};"></div>
                            <label for="filter-label-${label.id}">
                                ${this.escapeHtml(label.name)}
                                <small class="text-muted">(${label.is_global ? 'Global' : 'Individual'})</small>
                            </label>
                        </div>
                    `).join('');
                } else {
                    this.elements.labelsContainer.innerHTML = this.getEmptyHTML('No labels available');
                }
            },
            error: (xhr, status, error) => {
                console.error('Error loading labels:', error);
                this.elements.labelsContainer.innerHTML = this.getErrorHTML('Error loading labels');
            }
        });
    }

    /**
     * Load agents from API using jQuery AJAX
     */
    loadAgents() {
        if (!this.elements.agentsContainer) return;

        this.elements.agentsContainer.innerHTML = this.getLoadingHTML();

        $.ajax({
            url: '/conversations/api/filtered-agents',
            method: 'GET',
            dataType: 'json',
            success: (data) => {
                if (data.success && data.agents && data.agents.length > 0) {
                    let html = '';

                    if (data.success === true) {
                        // Hierarchical view
                        data.agents.forEach(admin => {
                            html += this.renderAgentItem(admin, false);
                            if (admin.agents && admin.agents.length > 0) {
                                admin.agents.forEach(agent => {
                                    html += this.renderAgentItem(agent, true);
                                });
                            }
                        });
                    } else {
                        // Flat view
                        data.agents.forEach(agent => {
                            html += this.renderAgentItem(agent, false);
                        });
                    }

                    this.elements.agentsContainer.innerHTML = html;
                } else {
                    this.elements.agentsContainer.innerHTML = this.getEmptyHTML('No agents available');
                }
            },
            error: (xhr, status, error) => {
                console.error('Error loading agents:', error);
                this.elements.agentsContainer.innerHTML = this.getErrorHTML('Error loading agents');
            }
        });
    }

    /**
     * Render a single agent item
     */
    renderAgentItem(agent, isNested) {
        const icon = agent.role === 'admin' ? 'mdi-shield-account' : 'mdi-account';
        const style = isNested ? 'style="padding-left: 30px;"' : '';

        return `
            <div class="filter-agent-item" ${style}>
                <input type="checkbox" id="filter-agent-${agent.id}" value="${agent.id}" onchange="conversationFilters.handleAgentChange(${agent.id}, this.checked)">
                <label for="filter-agent-${agent.id}">
                    <i class="mdi ${icon}"></i>
                    ${this.escapeHtml(agent.name)}
                    <small class="text-muted">(${agent.role})</small>
                </label>
            </div>
        `;
    }

    /**
     * Handle tag change event
     */
    handleTagChange(tagId, checked) {
        if (checked) {
            if (!this.state.tags.includes(tagId)) {
                this.state.tags.push(tagId);
            }
        } else {
            this.state.tags = this.state.tags.filter(id => id !== tagId);
        }
    }

    /**
     * Toggle tag selection (kept for backward compatibility)
     */
    toggleTag(tagId) {
        const checkbox = document.getElementById(`filter-tag-${tagId}`);
        if (!checkbox) return;

        checkbox.checked = !checkbox.checked;
        this.handleTagChange(tagId, checkbox.checked);
    }

    /**
     * Handle label change event
     */
    handleLabelChange(labelId, checked) {
        if (checked) {
            if (!this.state.labels.includes(labelId)) {
                this.state.labels.push(labelId);
            }
        } else {
            this.state.labels = this.state.labels.filter(id => id !== labelId);
        }
    }

    /**
     * Toggle label selection (kept for backward compatibility)
     */
    toggleLabel(labelId) {
        const checkbox = document.getElementById(`filter-label-${labelId}`);
        if (!checkbox) return;

        checkbox.checked = !checkbox.checked;
        this.handleLabelChange(labelId, checkbox.checked);
    }

    /**
     * Handle agent change event
     */
    handleAgentChange(agentId, checked) {
        if (checked) {
            if (!this.state.agents.includes(agentId)) {
                this.state.agents.push(agentId);
            }
        } else {
            this.state.agents = this.state.agents.filter(id => id !== agentId);
        }
    }

    /**
     * Toggle agent selection (kept for backward compatibility)
     */
    toggleAgent(agentId) {
        const checkbox = document.getElementById(`filter-agent-${agentId}`);
        if (!checkbox) return;

        checkbox.checked = !checkbox.checked;
        this.handleAgentChange(agentId, checkbox.checked);
    }

    /**
     * Handle date filter change
     */
    handleDateFilterChange(e) {
        const customRange = document.getElementById('customDateRange');

        if (e.target.value === 'custom') {
            customRange.style.display = 'block';
        } else {
            customRange.style.display = 'none';
        }
    }

    /**
     * Handle channel change
     */
    handleChannelChange(channel, checked) {
        if (checked) {
            if (!this.state.channels.includes(channel)) {
                this.state.channels.push(channel);
            }
        } else {
            this.state.channels = this.state.channels.filter(c => c !== channel);
        }
    }

    /**
     * Apply all filters
     */
    apply() {
        console.log('🔍 Apply filters called');

        // Collect date filter
        const selectedDateFilter = document.querySelector('input[name="dateFilter"]:checked');
        if (selectedDateFilter) {
            this.state.dateRange = selectedDateFilter.value;

            if (selectedDateFilter.value === 'custom') {
                this.state.dateFrom = document.getElementById('dateFrom')?.value;
                this.state.dateTo = document.getElementById('dateTo')?.value;
            }
        } else {
            this.state.dateRange = null;
        }

        // Collect AI filters
        this.updateAIState();

        console.log('📊 Filter state:', this.state);
        console.log('🔗 Callback registered:', !!this.callbacks.onApply);

        // Update UI
        this.updateBadge();
        this.updateActiveSummary();

        // Execute callback
        if (this.callbacks.onApply) {
            console.log('🚀 Executing apply callback');
            this.callbacks.onApply(this.state);
        } else {
            console.warn('⚠️ No onApply callback registered!');
        }

        // Close sidebar
        this.close();

        // Show notification
        this.showNotification('Filters applied successfully', 'success');
    }

    /**
     * Clear all filters
     */
    clear() {
        // Reset state
        this.state = {
            tags: [],
            labels: [],
            agents: [],
            dateRange: null,
            dateFieldType: 'last_activity', // Reset to default
            dateFrom: null,
            dateTo: null,
            noResponse24h: false,
            channels: [],
            aiConversation: null,
            aiFollowup: null
        };

        // Reset date field type selector
        const dateFieldSelect = document.getElementById('dateFieldType');
        if (dateFieldSelect) {
            dateFieldSelect.value = 'last_activity';
            this.handleDateFieldTypeChange('last_activity');
        }

        // Continue with existing clear logic
        this.state = {
            tags: [],
            labels: [],
            agents: [],
            dateRange: null,
            dateFrom: null,
            dateTo: null,
            noResponse24h: false,
            channels: [],
            aiConversation: null,
            aiFollowup: null
        };

        // Uncheck all checkboxes
        document.querySelectorAll('.filter-sidebar input[type="checkbox"]').forEach(cb => {
            cb.checked = false;
        });

        // Uncheck all radio buttons
        document.querySelectorAll('.filter-sidebar input[type="radio"]').forEach(rb => {
            rb.checked = false;
        });

        // Clear date inputs
        const dateFrom = document.getElementById('dateFrom');
        const dateTo = document.getElementById('dateTo');
        if (dateFrom) dateFrom.value = '';
        if (dateTo) dateTo.value = '';

        // Hide custom date range
        const customRange = document.getElementById('customDateRange');
        if (customRange) customRange.style.display = 'none';

        // Update UI
        this.updateBadge();
        this.updateActiveSummary();

        // Execute callback
        if (this.callbacks.onClear) {
            this.callbacks.onClear();
        }

        this.showNotification('All filters cleared', 'info');
    }

    /**
     * Restore filter state to UI
     */
    restoreState() {
        // Restore tags
        this.state.tags.forEach(tagId => {
            const checkbox = document.getElementById(`filter-tag-${tagId}`);
            if (checkbox) checkbox.checked = true;
        });

        // Restore labels
        this.state.labels.forEach(labelId => {
            const checkbox = document.getElementById(`filter-label-${labelId}`);
            if (checkbox) checkbox.checked = true;
        });

        // Restore agents
        this.state.agents.forEach(agentId => {
            const checkbox = document.getElementById(`filter-agent-${agentId}`);
            if (checkbox) checkbox.checked = true;
        });

        // Restore date filter
        if (this.state.dateRange) {
            const dateRadio = document.getElementById(`date-${this.state.dateRange}`);
            if (dateRadio) dateRadio.checked = true;

            if (this.state.dateRange === 'custom') {
                const customRange = document.getElementById('customDateRange');
                if (customRange) customRange.style.display = 'block';

                if (this.state.dateFrom) {
                    const dateFrom = document.getElementById('dateFrom');
                    if (dateFrom) dateFrom.value = this.state.dateFrom;
                }
                if (this.state.dateTo) {
                    const dateTo = document.getElementById('dateTo');
                    if (dateTo) dateTo.value = this.state.dateTo;
                }
            }
        }

        // Restore no response filter
        const noResponseCb = document.getElementById('no-response-24h');
        if (noResponseCb) noResponseCb.checked = this.state.noResponse24h;

        // Restore channel filters
        this.state.channels.forEach(channel => {
            const checkbox = document.getElementById(`channel-${channel}`);
            if (checkbox) checkbox.checked = true;
        });

        // Restore AI filters
        if (this.state.aiConversation === 'on') {
            const cb = document.getElementById('ai-conversation-on');
            if (cb) cb.checked = true;
        } else if (this.state.aiConversation === 'off') {
            const cb = document.getElementById('ai-conversation-off');
            if (cb) cb.checked = true;
        }

        if (this.state.aiFollowup === 'on') {
            const cb = document.getElementById('ai-followup-on');
            if (cb) cb.checked = true;
        } else if (this.state.aiFollowup === 'off') {
            const cb = document.getElementById('ai-followup-off');
            if (cb) cb.checked = true;
        }
    }

    /**
     * Update filter badge
     */
    updateBadge() {
        if (!this.elements.badge || !this.elements.filterBtn) return;

        let count = 0;
        count += this.state.tags.length;
        count += this.state.labels.length;
        count += this.state.agents.length;
        count += (this.state.dateRange && this.state.dateRange !== 'all') ? 1 : 0;
        count += this.state.noResponse24h ? 1 : 0;
        count += this.state.channels.length;
        count += this.state.aiConversation ? 1 : 0;
        count += this.state.aiFollowup ? 1 : 0;

        if (count > 0) {
            this.elements.badge.textContent = count;
            this.elements.badge.style.display = 'flex';
            this.elements.filterBtn.classList.add('has-filters');
        } else {
            this.elements.badge.style.display = 'none';
            this.elements.filterBtn.classList.remove('has-filters');
        }
    }

    /**
     * Update active filters summary
     */
    updateActiveSummary() {
        if (!this.elements.activeSummary || !this.elements.activeList) return;

        const filterChips = [];

        // Add tag chips
        this.state.tags.forEach(tagId => {
            const checkbox = document.getElementById(`filter-tag-${tagId}`);
            if (checkbox) {
                const label = checkbox.nextElementSibling?.nextElementSibling;
                if (label) {
                    filterChips.push(this.createFilterChip('Tag', label.textContent, 'tags', tagId));
                }
            }
        });

        // Add label chips
        this.state.labels.forEach(labelId => {
            const checkbox = document.getElementById(`filter-label-${labelId}`);
            if (checkbox) {
                const label = checkbox.nextElementSibling?.nextElementSibling;
                if (label) {
                    const text = label.textContent.trim().split('(')[0].trim();
                    filterChips.push(this.createFilterChip('Label', text, 'labels', labelId));
                }
            }
        });

        // Add agent chips
        this.state.agents.forEach(agentId => {
            const checkbox = document.getElementById(`filter-agent-${agentId}`);
            if (checkbox) {
                const label = checkbox.nextElementSibling;
                if (label) {
                    const text = label.textContent.trim().split('(')[0].trim();
                    filterChips.push(this.createFilterChip('Agent', text, 'agents', agentId));
                }
            }
        });

        // Add date chip (skip if 'all' is selected)
        if (this.state.dateRange && this.state.dateRange !== 'all') {
            const dateLabels = {
                'today': 'Today',
                '24h': 'Last 24h',
                '7d': 'Last 7 days',
                'custom': 'Custom Range'
            };
            filterChips.push(this.createFilterChip('Date', dateLabels[this.state.dateRange], 'dateRange'));
        }

        // Add no response chip
        if (this.state.noResponse24h) {
            filterChips.push(this.createFilterChip('No Response', '24h', 'noResponse24h'));
        }

        // Add channel chips
        this.state.channels.forEach(channel => {
            const channelName = channel.charAt(0).toUpperCase() + channel.slice(1);
            filterChips.push(this.createFilterChip('Channel', channelName, 'channels', channel));
        });

        // Add AI chips
        if (this.state.aiConversation) {
            filterChips.push(this.createFilterChip('AI Conv', this.state.aiConversation.toUpperCase(), 'aiConversation'));
        }

        if (this.state.aiFollowup) {
            filterChips.push(this.createFilterChip('AI Followup', this.state.aiFollowup.toUpperCase(), 'aiFollowup'));
        }

        if (filterChips.length > 0) {
            this.elements.activeList.innerHTML = filterChips.join('');
            this.elements.activeSummary.style.display = 'block';
        } else {
            this.elements.activeSummary.style.display = 'none';
        }
    }

    /**
     * Create a filter chip HTML
     */
    createFilterChip(type, value, filterKey, filterId = null) {
        let onclickAttr;
        if (filterId !== null) {
            // Quote string values, but not numeric IDs
            const filterIdParam = typeof filterId === 'string'
                ? `'${filterId}'`
                : filterId;
            onclickAttr = `onclick="conversationFilters.removeFilter('${filterKey}', ${filterIdParam})"`;
        } else {
            onclickAttr = `onclick="conversationFilters.removeFilter('${filterKey}')"`;
        }

        return `
            <div class="active-filter-chip">
                <span>${type}: ${this.escapeHtml(value)}</span>
                <i class="mdi mdi-close" ${onclickAttr}></i>
            </div>
        `;
    }

    /**
     * Remove a single filter
     */
    removeFilter(filterType, value = null) {
        if (filterType === 'tags' || filterType === 'labels' || filterType === 'agents') {
            this.state[filterType] = this.state[filterType].filter(item => item != value);
            const checkbox = document.getElementById(`filter-${filterType.slice(0, -1)}-${value}`);
            if (checkbox) checkbox.checked = false;
        } else if (filterType === 'channels') {
            this.state.channels = this.state.channels.filter(item => item !== value);
            const checkbox = document.getElementById(`channel-${value}`);
            if (checkbox) checkbox.checked = false;
        } else if (filterType === 'dateRange') {
            this.state.dateRange = null;
            document.querySelectorAll('input[name="dateFilter"]').forEach(rb => rb.checked = false);
        } else if (filterType === 'noResponse24h') {
            this.state.noResponse24h = false;
            const cb = document.getElementById('no-response-24h');
            if (cb) cb.checked = false;
        } else if (filterType === 'aiConversation') {
            this.state.aiConversation = null;
            const cb1 = document.getElementById('ai-conversation-on');
            const cb2 = document.getElementById('ai-conversation-off');
            if (cb1) cb1.checked = false;
            if (cb2) cb2.checked = false;
        } else if (filterType === 'aiFollowup') {
            this.state.aiFollowup = null;
            const cb1 = document.getElementById('ai-followup-on');
            const cb2 = document.getElementById('ai-followup-off');
            if (cb1) cb1.checked = false;
            if (cb2) cb2.checked = false;
        }

        this.updateBadge();
        this.updateActiveSummary();

        if (this.callbacks.onApply) {
            this.callbacks.onApply(this.state);
        }
    }

    /**
     * Get current filter state
     */
    getState() {
        return { ...this.state };
    }

    /**
     * Set filter state
     */
    setState(newState) {
        this.state = { ...this.state, ...newState };
        this.updateBadge();
        this.updateActiveSummary();
    }

    /**
     * Register callback for filter apply
     */
    onApply(callback) {
        this.callbacks.onApply = callback;
    }

    /**
     * Register callback for filter clear
     */
    onClear(callback) {
        this.callbacks.onClear = callback;
    }

    /**
     * Helper: Escape HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Helper: Get loading HTML
     */
    getLoadingHTML() {
        return '<div class="text-center text-muted small"><i class="mdi mdi-loading mdi-spin"></i> Loading...</div>';
    }

    /**
     * Helper: Get empty HTML
     */
    getEmptyHTML(message) {
        return `<div class="text-muted small text-center">${message}</div>`;
    }

    /**
     * Helper: Get error HTML
     */
    getErrorHTML(message) {
        return `<div class="text-danger small text-center">${message}</div>`;
    }

    /**
     * Show notification
     */
    showNotification(message, type = 'success') {
        const bgColor = type === 'success' ? '#28a745' : (type === 'error' ? '#dc3545' : '#17a2b8');
        const icon = type === 'success' ? 'check-circle' : (type === 'error' ? 'alert-circle' : 'information');

        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${bgColor};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 10001;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        `;

        notification.innerHTML = `
            <i class="mdi mdi-${icon}" style="font-size: 20px;"></i>
            <span>${message}</span>
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
}

// Initialize global instance immediately
window.conversationFilters = new ConversationFilters();
console.log('✅ ConversationFilters class loaded (using jQuery AJAX)');

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ConversationFilters;
}

