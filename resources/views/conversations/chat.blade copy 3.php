@extends('layouts.master')

@section('title', 'Conversations')

@push('styles')
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
@endpush

@section('content')

<style>

.conversation-count {
    background: #8e83a3;
    color: white;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 18px;
    text-align: center;
}

/* WhatsApp-style Date Separator */
.date-separator {
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 30px 0 20px 0;
    padding: 0 20px;
}

.date-separator-line {
    flex: 1;
    height: 1px;
    background: linear-gradient(to right, transparent, #d1d5db, transparent);
}

.date-separator-text {
    padding: 6px 16px;
    background: #e9ecef;
    color: #6c757d;
    font-size: 12px;
    font-weight: 500;
    border-radius: 12px;
    margin: 0 15px;
    white-space: nowrap;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    letter-spacing: 0.3px;
}

/* Conversation assignment indicators */
.conversation-item.assigned-to-me {
    border-left: 3px solid #28a745;
}

.conversation-item.unassigned {
    border-left: 3px solid #ffc107;
}

.conversation-item.assigned-to-other {
    border-left: 3px solid #6c757d;
}

.assignment-indicator {
    font-size: 14px;
    margin-left: 5px;
    color: #28a745;
}

.assignment-indicator.unassigned {
    color: #ffc107;
}

.assigned-agent {
    color: #6c757d;
    font-size: 11px;
    margin-top: 2px;
    display: block;
}

/* Filter tabs styling */
#filterTabs .nav-link {
    font-size: 13px;
    padding: 3px 12px;
    border-radius: 0;
    border-color: transparent;
    border-right: 1px solid #ebedf2;
}
#filterTabs .nav-item:last-child .nav-link {border-right: 0;}
#filterTabs .nav-link.active, #filterTabs .nav-link:hover {
    background-color: #007bff;
    color: white;
}

/* Conversation status indicators */
.conversation-status {
    display: flex;
    align-items: center;
    gap: 5px;
}

/* Three-dot menu styling */
.conversation-menu {
    position: relative;
}

.conversation-menu-btn {
    background: none;
    border: none;
    color: #6c757d;
    font-size: 18px;
    cursor: pointer;
    padding: 0;
    display: none;
}

.conversation-item:hover .conversation-menu-btn {
    display: block;
}

/* Show menu button on mobile devices */
@media (max-width: 768px) {
    .conversation-menu-btn {
        display: block;
    }
}

.conversation-menu-btn:hover {
    color: #495057;
}

.conversation-menu-dropdown {
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    min-width: 180px;
    z-index: 1000;
    display: none;
}

.conversation-menu-dropdown.show {
    display: block;
}

.conversation-menu-item {
    padding: 10px 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: background-color 0.2s;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    color: #495057;
    position: relative;
}

.conversation-menu-item:hover {
    background-color: #f8f9fa;
}

.conversation-menu-item:active {
    background-color: #e9ecef;
}

.conversation-menu-item i {
    font-size: 16px;
}

/* Mobile: Better touch feedback */
@media (max-width: 768px) {
    .conversation-menu-item {
        padding: 12px 15px;
        font-size: 15px;
    }

    .conversation-menu-item i {
        font-size: 18px;
    }
}

/* Assign Agent Modal */
.assign-agent-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.assign-agent-modal.show {
    display: flex;
}

.assign-agent-content {
    background: white;
    padding: 20px;
    border-radius: 8px;
    min-width: 400px;
    max-width: 90%;
    max-height: 80vh;
    overflow-y: auto;
}

.agent-list {
    max-height: 300px;
    overflow-y: auto;
}

.agent-item {
    padding: 10px;
    cursor: pointer;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    margin-bottom: 8px;
    transition: all 0.2s;
}

.agent-item:hover {
    background-color: #f8f9fa;
    border-color: #007bff;
}

.agent-item.selected {
    background-color: #e7f3ff;
    border-color: #007bff;
}

/* Tag badges in conversation list */
.conversation-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 4px;
}

.conversation-tag-icon {
    padding: 2px 8px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    font-size: 11px;
    font-weight: 500;
    color: white;
    white-space: nowrap;
    max-width: 120px;
}

.conversation-tag-icon:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.conversation-tag-icon i {
    font-size: 10px;
    color: white;
    flex-shrink: 0;
}

.conversation-tag-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .conversation-tag-icon {
        max-width: 100px;
        font-size: 10px;
        padding: 2px 6px;
    }
}

@media (max-width: 480px) {
    .conversation-tag-icon {
        max-width: 80px;
        font-size: 9px;
        padding: 1px 5px;
    }

    .conversation-tag-icon i {
        font-size: 9px;
    }
}

/* Label badges in conversation list */
.conversation-labels {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 4px;
}

.conversation-label-badge {
    padding: 2px 8px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 500;
    color: white;
    white-space: nowrap;
    max-width: 120px;
    cursor: pointer;
    transition: all 0.2s;
}

.conversation-label-badge:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.conversation-label-badge i {
    font-size: 10px;
    flex-shrink: 0;
}

.label-name {
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Responsive adjustments for labels */
@media (max-width: 768px) {
    .conversation-label-badge {
        max-width: 100px;
        font-size: 10px;
    }
}

/* ========================================
   HYBRID SEARCH STYLES
   ======================================== */

/* Search status indicator at top of conversation list */
.search-status-indicator {
    position: sticky;
    top: 0;
    z-index: 10;
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    font-size: 0.875rem;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.search-status-indicator .mdi-loading {
    color: #8e83a3;
}

/* Deep search indicator badge */
.deep-search-indicator {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border: 1px solid #90caf9;
    border-radius: 4px;
    font-size: 0.75rem;
    color: #1976d2;
    margin-top: 4px;
    cursor: help;
    transition: all 0.2s;
    animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.deep-search-indicator:hover {
    background: linear-gradient(135deg, #bbdefb 0%, #90caf9 100%);
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(25, 118, 210, 0.2);
}

.deep-search-indicator i {
    font-size: 0.875rem;
    flex-shrink: 0;
}

/* Highlight matched conversations */
.conversation-item.server-match {
    border-left: 3px solid #2196f3;
    background: linear-gradient(to right, rgba(33, 150, 243, 0.05) 0%, transparent 100%);
}

.conversation-item.client-match {
    border-left: 3px solid #4caf50;
    background: linear-gradient(to right, rgba(76, 175, 80, 0.05) 0%, transparent 100%);
}

.conversation-item.client-match.server-match {
    border-left: 3px solid #9c27b0;
    background: linear-gradient(to right, rgba(156, 39, 176, 0.05) 0%, transparent 100%);
}

/* Highlighted text in search results */
mark, mark.search-highlight {
    background-color: #ffeb3b;
    padding: 2px 4px;
    border-radius: 3px;
    font-weight: 600;
    color: #000;
    box-shadow: 0 0 0 2px rgba(255, 235, 59, 0.3);
    animation: highlightPulse 2s ease-in-out;
}

@keyframes highlightPulse {
    0%, 100% {
        background-color: #ffeb3b;
    }
    50% {
        background-color: #ffd54f;
    }
}

/* Highlight in message bubbles - different styling for incoming/outgoing */
.message-item.incoming mark.search-highlight {
    background-color: #fff176;
    color: #000;
}

.message-item.outgoing mark.search-highlight {
    background-color: #ffd54f;
    color: #000;
}

/* Responsive adjustments for search */
@media (max-width: 768px) {
    .search-status-indicator {
        font-size: 0.8rem;
    }
    
    .search-status-indicator .d-flex {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 4px;
    }
    
    .deep-search-indicator {
        font-size: 0.7rem;
        padding: 3px 6px;
    }
}

@media (max-width: 480px) {
    .conversation-label-badge {
        max-width: 80px;
        font-size: 9px;
    }
}

/* Assign Tags Modal */
.assign-tags-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.assign-tags-modal.show {
    display: flex;
}

.assign-tags-content {
    background: white;
    padding: 20px;
    border-radius: 8px;
    min-width: 500px;
    max-width: 90%;
    max-height: 80vh;
    overflow-y: auto;
}

.tags-list {
    max-height: 300px;
    overflow-y: auto;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.tag-item {
    padding: 8px 16px;
    cursor: pointer;
    border: 2px solid transparent;
    border-radius: 20px;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: white;
    font-size: 13px;
    font-weight: 500;
}

.tag-item:hover {
    opacity: 0.8;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.tag-item.selected {
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2);
}

.tag-item i {
    font-size: 16px;
}

.current-tags-container {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    min-height: 40px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
}

.current-tag-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 16px;
    color: white;
    font-size: 12px;
    font-weight: 500;
}

.current-tag-badge .remove-tag {
    cursor: pointer;
    margin-left: 4px;
    opacity: 0.8;
    transition: opacity 0.2s;
}

.current-tag-badge .remove-tag:hover {
    opacity: 1;
}

@media (max-width: 768px) {
    .assign-tags-content {
        min-width: 95%;
        padding: 15px;
    }

    .tags-list {
        max-height: 250px;
    }
}

/* Assign Labels Modal */
.assign-labels-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.assign-labels-modal.show {
    display: flex;
}

.assign-labels-content {
    background: white;
    padding: 20px;
    border-radius: 8px;
    min-width: 500px;
    max-width: 90%;
    max-height: 80vh;
    overflow-y: auto;
}

.labels-list {
    max-height: 300px;
    overflow-y: auto;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.label-item {
    padding: 8px 16px;
    cursor: pointer;
    border: 2px solid transparent;
    border-radius: 20px;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: white;
    font-size: 13px;
    font-weight: 500;
}

.label-item:hover {
    opacity: 0.8;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.label-item.selected {
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2);
}

.label-item i {
    font-size: 16px;
}

.current-labels-container {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    min-height: 40px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
}

.current-label-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 16px;
    color: white;
    font-size: 13px;
    margin-right: 8px;
    margin-bottom: 8px;
}

.remove-label {
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.2s;
}

.remove-label:hover {
    opacity: 1;
}

@media (max-width: 768px) {
    .assign-labels-content {
        min-width: 95%;
        padding: 15px;
    }

    .labels-list {
        max-height: 250px;
    }
}

/* AI Summary Styling */
.ai-summary-content {
    padding: 10px;
}

.ai-summary-content .summary-list {
    list-style: none;
    padding-left: 0;
    margin: 15px 0;
}

.ai-summary-content .summary-list li {
    padding: 10px 15px;
    margin-bottom: 8px;
    background: #f8f9fa;
    border-left: 3px solid #7c3aed;
    border-radius: 4px;
    line-height: 1.6;
}

.ai-summary-content .summary-list li strong {
    color: #7c3aed;
    font-weight: 600;
}

.ai-summary-content p {
    margin: 10px 0;
    line-height: 1.6;
    color: #495057;
}

.ai-summary-content p:first-child {
    margin-top: 0;
}

.ai-summary-content p:last-child {
    margin-bottom: 0;
}

.message-bubble p:last-child {
  margin-bottom: 0!important;
}

/* Message bubble with time inside */
.message-bubble {
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
    padding: 6px 8px 4px 8px !important;
    margin-bottom: 0 !important;
    min-width: 80px;
}

.message-text {
    word-wrap: break-word;
    margin-bottom: 0;
    line-height: 1.4;
}

.message-text p {
    margin: 0;
}

.message-text p:last-child {
    margin-bottom: 0;
}

.message-time {
    font-size: 10px !important;
    color: #667781 !important;
    text-align: right !important;
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 3px !important;
    margin-top: 0 !important;
    margin-bottom: 0 !important;
    line-height: 1 !important;
    align-self: flex-end;
}

.message-item.incoming .message-time {
    color: #667781 !important;
    text-align: right !important;
}

.message-item.outgoing .message-time {
    color: #667781 !important;
    text-align: right !important;
}

/* Message status icons */
.message-status-icon {
    font-size: 14px;
    opacity: 0.7;
    vertical-align: middle;
}

.message-status-icon.message-status-read {
    color: #53bdeb;
    opacity: 1;
}

.message-status-icon.message-status-failed {
    color: #dc3545;
    opacity: 1;
}

.message-status-icon.message-status-pending {
    color: #ffc107;
    opacity: 0.8;
}

.ai-summary-content a {
    color: #7c3aed;
    text-decoration: none;
    font-weight: 500;
    border-bottom: 1px solid #c4b5fd;
    transition: all 0.2s ease;
}

.ai-summary-content a:hover {
    color: #6d28d9;
    border-bottom-color: #7c3aed;
    background-color: #f3f4f6;
}

#aiSummaryModal .modal-dialog {
    max-width: 600px;
}

#aiSummaryModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
}
.contact-name {
    cursor: pointer;
    /* color: #007bff; */
}

/* Welcome container styling */
.welcome-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
}

.welcome-container .welcome-message {
    text-align: center;
    padding: 40px;
}

.welcome-container .welcome-content {
    max-width: 400px;
    margin: 0 auto;
}

.welcome-container .welcome-icon {
    font-size: 80px;
    color: #c3cad9;
    margin-bottom: 20px;
}

.welcome-container h5 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 10px;
}

.welcome-container p {
    color: #6c757d;
    margin: 0;
}

.global-ai-dropdown {
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    border: none;
    border-radius: 5px;
    padding: 5px;
    margin: 0;
    font-size: 14px;
    font-weight: 500;
    color: #495057;
    background-color: #f8f9fa;
}

.global-ai-dropdown .form-switch .form-check-input {
    width: 2.5rem;
    height: 1.3rem;
    cursor: pointer;
}

/* Search Suggestions Dropdown */
.search-suggestions-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    margin-top: 4px;
    z-index: 1000;
    max-height: 300px;
    overflow-y: auto;
}

.search-suggestions-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 15px;
    border-bottom: 1px solid #f0f0f0;
    background: #f8f9fa;
    border-radius: 8px 8px 0 0;
}

.search-suggestions-header span {
    font-size: 12px;
    font-weight: 600;
    color: #6c757d;
    text-transform: uppercase;
}

.btn-clear-history {
    background: none;
    border: none;
    color: #dc3545;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
    transition: background 0.2s;
}

.btn-clear-history:hover {
    background: #ffe5e5;
}

.search-suggestions-list {
    padding: 5px 0;
}

.search-suggestion-item {
    padding: 10px 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: background 0.2s;
    border-bottom: 1px solid #f5f5f5;
}

.search-suggestion-item:last-child {
    border-bottom: none;
}

.search-suggestion-item:hover {
    background: #f8f9fa;
}

.search-suggestion-item i {
    color: #6c757d;
    font-size: 16px;
}

.search-suggestion-text {
    flex: 1;
    color: #495057;
    font-size: 14px;
}

.search-suggestion-count {
    font-size: 11px;
    color: #6c757d;
    background: #e9ecef;
    padding: 2px 8px;
    border-radius: 10px;
}

.no-suggestions {
    padding: 20px;
    text-align: center;
    color: #6c757d;
    font-size: 13px;
}

</style>

    <div class="chat-container">
        <!-- Chatwoot User Info Bar -->
        <div class="chatwoot-user-bar">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-account-circle text-white me-0 me-md-2" style="font-size: 24px;"></i>
                    <div class="d-none d-md-block" style="line-height: 10px;">
                        <small class="text-white-50 d-block" style="font-size: 10px;">CRM User</small>
                        <strong class="text-white" style="font-size: 11px;">{{ Auth::user()->name }}</strong>
                    </div>
                </div>

                <div class="text-white-50" style="font-size: 20px;">→</div>

                <div class="d-flex align-items-center">
                    <i class="mdi mdi-chat-processing text-success me-2" style="font-size: 24px;"></i>
                    <div class="d-none d-md-block" style="line-height: 10px;">
                        <small class="text-white-50 d-block" style="font-size: 10px;">Chatwoot Agent</small>
                        <strong class="text-white" style="font-size: 11px;">{{ $chatwootAuth->chatwoot_user_name ?? $chatwootAuth->chatwoot_email }}</strong>
                    </div>
                </div>
            </div>
            <form action="{{ route('chatwoot.logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light" title="Logout from Chatwoot">
                    <i class="mdi mdi-logout me-0 "></i>
                </button>
            </form>
        </div>

        <!-- Channel Tabs -->
        <div class="channel-tabs-container">
            <div class="channel-tabs" id="channelTabs">
                <!-- Tabs will be populated by JavaScript -->
            </div>
        </div>

        <!-- Main Chat Interface -->
        <div class="chat-interface">
            <!-- Sidebar with Conversations List -->
            <div class="conversations-sidebar" id="conversationsList">
                <div class="sidebar-header">
                    <div class="d-flex align-items-center gap-2 w-100">
                        <div class="search-container flex-grow-1 position-relative">
                            <input type="text" class="form-control search-input" placeholder="Search conversations..." id="searchConversations" autocomplete="off">
                            <i class="mdi mdi-magnify search-icon"></i>
                            <!-- Search Suggestions Dropdown -->
                            <div class="search-suggestions-dropdown" id="searchSuggestions" style="display: none;">
                                <div class="search-suggestions-header">
                                    <span>Recent Searches</span>
                                    <button class="btn-clear-history" id="clearSearchHistory" title="Clear history">
                                        <i class="mdi mdi-delete-outline"></i>
                                    </button>
                                </div>
                                <div class="search-suggestions-list" id="searchSuggestionsList">
                                    <!-- Suggestions will be populated here -->
                                </div>
                            </div>
                        </div>
                        <div class="btn-group">
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="mdi mdi-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end global-ai-dropdown">
                                <li>
                                    <div class="dropdown-item d-flex align-items-center justify-content-between">
                                        <label class="form-check-label mb-0" for="globalAiToggle">
                                            <i class="mdi mdi-robot me-1"></i> Global AI
                                        </label>
                                        <div class="form-check form-switch my-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="globalAiToggle">
                                        </div>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="#" id="syncConversationsBtn" onclick="syncConversations(); return false;">
                                        <i class="mdi mdi-sync me-1"></i> Sync Conversations
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="conversation-tabs mb-2 position-relative">
                    <ul class="nav nav-tabs" id="filterTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="mine-tab" data-bs-toggle="tab" data-bs-target="#mine" type="button" role="tab" aria-controls="mine" aria-selected="true">
                                Mine <span class="conversation-count mine-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="unassigned-tab" data-bs-toggle="tab" data-bs-target="#unassigned" type="button" role="tab" aria-controls="unassigned" aria-selected="false">
                                Unassigned <span class="conversation-count unassigned-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="unread-tab" data-bs-toggle="tab" data-bs-target="#unread" type="button" role="tab" aria-controls="unread" aria-selected="false">
                                Unread <span class="conversation-count unread-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="missed-tab" data-bs-toggle="tab" data-bs-target="#missed" type="button" role="tab" aria-controls="missed" aria-selected="false">
                                Missed <span class="conversation-count missed-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab" aria-controls="all" aria-selected="false">
                                All <span class="conversation-count all-count">0</span>
                            </button>
                        </li>
                    </ul>

                </div>
                <div class="conversations-list" id="conversationsContainer">
                    <!-- Conversations will be populated by JavaScript -->
                </div>
            </div>

            <!-- Chat Messages Area -->
            <div class="chat-messages-area" id="chatArea">
                <div class="chat-header" id="chatHeader" style="display: none;">
                    <div class="contact-info">
                        <button class="btn back-icon"><i class="fa fa-arrow-left" aria-hidden="true"></i></button>

                        <div class="contact-avatar">
                            <img id="contactAvatar" src="" alt="Avatar" style="display: none;">
                            <div class="avatar-placeholder" id="avatarPlaceholder">
                                <i class="mdi mdi-account"></i>
                            </div>
                        </div>
                        <div class="contact-details">
                            <h6 class="contact-name" id="contactName">Select a conversation</h6>
                                <small class="contact-phone-email" id="contactPhoneEmail"></small>
                            {{-- <small class="contact-status" id="contactStatus">Online</small> --}}
                        </div>
                    </div>

                    <div class="chat-actions">
                        <button class="btn btn-primary btn-sm" id="aiSummaryBtn" title="AI Summary">
                            <i class="mdi mdi-brain"></i>
                            <!-- <span>AI Summary</span> -->
                        </button>
                        <button class="btn btn-primary btn-sm" id="assignToMeBtn" title="Assign to Me" style="display: none;">
                            <i class="mdi mdi-account-plus"></i>
                            <!-- <span>Assign to Me</span> -->
                        </button>

                        <div class="btn-group">
                            <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu bg-primary text-white">
                                <li>
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" id="aiFollowupToggle" checked>
                                        <label class="form-check-label" for="aiFollowupToggle">
                                            AI Followup
                                        </label>
                                    </div>
                                </li>
                                <li>
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" id="aiConversationToggle" checked>
                                        <label class="form-check-label" for="aiConversationToggle">
                                            AI Conversation
                                        </label>
                                    </div>
                                </li>
                                <!-- <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.3);"></li>
                                <li>
                                    <div class="form-check ms-2">
                                        <input class="form-check-input" type="checkbox" id="notificationToggle" checked>
                                        <label class="form-check-label" for="notificationToggle">
                                            <i class="mdi mdi-bell"></i> Notifications
                                        </label>
                                    </div>
                                </li> -->
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Welcome Container (shown when no conversation is selected) -->
                <div class="welcome-container" id="welcomeContainer">
                    <div class="welcome-message">
                        <div class="welcome-content">
                            <i class="mdi mdi-message-text-outline welcome-icon"></i>
                            <h5>Welcome to Conversations</h5>
                            <p>Select a conversation from the sidebar to start chatting</p>
                        </div>
                    </div>
                </div>

                <!-- Messages Container (shown when a conversation is selected) -->
                <div class="messages-container d-none" id="messagesContainer">
                    <!-- Messages will be populated here -->
                </div>

                <div class="message-input-area" id="messageInputArea" style="display: none;">
                    <div class="input-container">
                        {{-- <button class="btn btn-outline-secondary attachment-btn" title="Attach file">
                            <i class="mdi mdi-paperclip"></i>
                        </button> --}}
                        <!-- <input type="text" class="form-control message-input" placeholder="Type a message..." id="messageInput"> -->
                         <textarea class="form-control message-input" placeholder="Type a message..." id="messageInput" rows="2" style="resize: none; overflow-y: auto;"></textarea>
                        <button class="btn send-btn" id="sendButton" title="Send as User">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Agent Modal -->
    <div class="assign-agent-modal" id="assignAgentModal">
        <div class="assign-agent-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Assign Agent</h5>
                <button type="button" class="btn-close" onclick="closeAssignAgentModal()"></button>
            </div>
            <div class="agent-list" id="agentsList">
                <div class="text-center">
                    <i class="mdi mdi-loading mdi-spin"></i> Loading agents...
                </div>
            </div>
            <div class="mt-3 d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-secondary" onclick="closeAssignAgentModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmAssignBtn" onclick="confirmAssignAgent()">Assign</button>
            </div>
        </div>
    </div>

    <!-- AI Summary Modal bootstrape 5 modal centered-->
    <div class="modal fade" id="aiSummaryModal" tabindex="-1" aria-labelledby="aiSummaryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="aiSummaryModalLabel">AI Summary</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="ai-summary-content" id="aiSummaryContent">
                        <div class="text-center">
                            <i class="mdi mdi-loading mdi-spin"></i> Loading AI summary...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Assign Tags Modal -->
    <div class="assign-tags-modal" id="assignTagsModal">
        <div class="assign-tags-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">
                    <i class="mdi mdi-tag me-2"></i><span id="modalTitle">Assign Tag</span>
                </h5>
                <button type="button" class="btn-close" onclick="closeAssignTagsModal()"></button>
            </div>

            <!-- Info Alert -->
            <div class="alert alert-info alert-dismissible fade show" role="alert" style="font-size: 13px;">
                <i class="mdi mdi-information me-2"></i>
                <strong>Note:</strong> Only one tag can be assigned per conversation. Selecting a new tag will replace the current one.
            </div>

            <!-- Current Tag Section -->
            <div class="mb-3">
                <h6 class="text-muted small mb-2">Current Tag:</h6>
                <div class="current-tags-container" id="currentTagsContainer">
                    <div class="text-center text-muted small">
                        <i class="mdi mdi-loading mdi-spin"></i> Loading...
                    </div>
                </div>
            </div>

            <!-- Available Tags Section -->
            <div class="mb-3">
                <h6 class="text-muted small mb-2">Select a Tag:</h6>
                <div class="tags-list" id="tagsList">
                    <div class="text-center">
                        <i class="mdi mdi-loading mdi-spin"></i> Loading tags...
                    </div>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-secondary" onclick="closeAssignTagsModal()">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmAssignTagsBtn" onclick="confirmAssignTags()">Assign Tag</button>
            </div>
        </div>
    </div>

    <!-- Assign Labels Modal -->
    <div class="assign-labels-modal" id="assignLabelsModal">
        <div class="assign-labels-content">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">
                    <i class="mdi mdi-label me-2"></i>Assign Labels
                </h5>
                <button type="button" class="btn-close" onclick="closeAssignLabelsModal()"></button>
            </div>

            <!-- Info Alert -->
            <div class="alert alert-info alert-dismissible fade show" role="alert" style="font-size: 13px;">
                <i class="mdi mdi-information me-2"></i>
                <strong>Note:</strong> Labels are for filtering only and don't affect AI responses. You can assign multiple labels to a conversation.
            </div>

            <!-- Current Labels Section -->
            <div class="mb-3">
                <h6 class="text-muted small mb-2">Current Labels:</h6>
                <div class="current-labels-container" id="currentLabelsContainer">
                    <div class="text-center text-muted small">
                        <i class="mdi mdi-loading mdi-spin"></i> Loading...
                    </div>
                </div>
            </div>

            <!-- Available Labels Section -->
            <div class="mb-3">
                <h6 class="text-muted small mb-2">Available Labels:</h6>
                <div class="labels-list" id="labelsListContainer">
                    <div class="text-center">
                        <i class="mdi mdi-loading mdi-spin"></i> Loading labels...
                    </div>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-secondary" onclick="closeAssignLabelsModal()">Close</button>
                <button type="button" class="btn btn-primary" id="confirmAssignLabelsBtn" onclick="confirmAssignLabels()">Assign Selected</button>
            </div>
        </div>
    </div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

<script>
    class ConversationChat {
        constructor() {
            this.currentChannel = null;
            this.activeConversation = null;
            this.activeConversationClientId = null; // Client ID of active conversation
            window.activeConversationId = null; // Expose to global notification system
            this.channels = [];
            this.conversations = [];
            this.allConversations = [];       // Store all conversations for filtering
            this.currentFilter = 'mine';      // Current filter: mine, unassigned, all
            this.presenceChannel = null;      // presence-conversation.{id}
            this.privateChannel = null;       // private-conversation.{id}
            this.conversationListChannel = null; // General conversation list updates
            this.typingTimeout = null;
            this.isTyping = false;
            this.currentUserId = null;        // Current user ID
            this.currentUserRole = null;      // Current user role
            this.targetConversationId = null; // Conversation to auto-select from URL
            this.drafts = this.loadDrafts();  // Load drafts from localStorage
            this.draftSaveTimeout = null;     // Debounce timer for draft saving
            this.isSwitchingConversation = false; // Prevent rapid conversation switching
            
            // Hybrid search properties
            this.searchTimeout = null;        // Debounce timer for client search
            this.deepSearchTimeout = null;    // Debounce timer for server search
            this.isDeepSearching = false;     // Flag to prevent duplicate searches
            this.currentSearchQuery = '';     // Current search query
            this.searchHistory = this.loadSearchHistory(); // Load search history from localStorage
            this.searchCache = {};            // Cache for search results

            this.init();
        }

        async init() {
            // Debug Echo connection
            if (window.Echo) {
                console.log('Echo is available:', window.Echo);

                // Add connection event listeners
                window.Echo.connector.pusher.connection.bind('connected', () => {
                    console.log('WebSocket connected successfully');
                });

                window.Echo.connector.pusher.connection.bind('disconnected', () => {
                    console.log('WebSocket disconnected');
                });

                window.Echo.connector.pusher.connection.bind('error', (error) => {
                    console.error('WebSocket connection error:', error);
                });

                window.Echo.connector.pusher.connection.bind('state_change', (states) => {
                    console.log('WebSocket state change:', states);
                });
            } else {
                console.error('Echo is not available - WebSocket functionality will not work');
            }

            // IMPORTANT: Load current user FIRST before loading channels
            // This ensures currentUserId is available when filtering conversations
            await this.loadCurrentUser();

            // Check for conversation_id in URL before loading channels
            this.targetConversationId = this.getTargetConversationFromURL();

            // If we have a target conversation, we need to use 'all' filter to ensure we can see it
            if (this.targetConversationId) {
                this.currentFilter = 'all';
                console.log('Target conversation detected, using "all" filter');
            }

            // Load channels AFTER user data is loaded
            await this.loadChannels();

            this.bindDomEvents();
            this.joinGeneralChannels();
            this.loadGlobalAIState();
            // No polling — real-time takes over
        }

        /* ---------- Draft Management ---------- */

        loadDrafts() {
            try {
                const drafts = localStorage.getItem('conversation_drafts');
                return drafts ? JSON.parse(drafts) : {};
            } catch (e) {
                console.error('Error loading drafts:', e);
                return {};
            }
        }

        saveDrafts() {
            try {
                localStorage.setItem('conversation_drafts', JSON.stringify(this.drafts));
            } catch (e) {
                console.error('Error saving drafts:', e);
            }
        }

        saveDraft(conversationId, message) {
            if (!conversationId) return;

            // Ensure conversationId is a string for consistency
            const convId = String(conversationId);

            if (message && message.trim()) {
                this.drafts[convId] = message.trim();
            } else {
                delete this.drafts[convId];
            }
            this.saveDrafts();

            // Only update indicator if not the active conversation
            if (this.activeConversation != conversationId) {
                this.updateDraftIndicator(conversationId);
            }
        }

        getDraft(conversationId) {
            if (!conversationId) return '';
            const convId = String(conversationId);
            return this.drafts[convId] || '';
        }

        clearDraft(conversationId) {
            if (!conversationId) return;
            const convId = String(conversationId);
            delete this.drafts[convId];
            this.saveDrafts();
            // Always update indicator when clearing draft
            this.updateDraftIndicator(conversationId);
        }
        
        /* ---------- Search History Methods ---------- */
        
        loadSearchHistory() {
            try {
                const history = localStorage.getItem('search_history');
                return history ? JSON.parse(history) : [];
            } catch (e) {
                console.error('Error loading search history:', e);
                return [];
            }
        }
        
        saveSearchHistory() {
            try {
                localStorage.setItem('search_history', JSON.stringify(this.searchHistory));
            } catch (e) {
                console.error('Error saving search history:', e);
            }
        }
        
        addToSearchHistory(query, resultsCount = 0) {
            if (!query || query.length < 2) return;
            
            // Remove if already exists
            this.searchHistory = this.searchHistory.filter(item => item.query !== query);
            
            // Add to beginning
            this.searchHistory.unshift({
                query: query,
                count: resultsCount,
                timestamp: Date.now()
            });
            
            // Keep only last 10 searches
            this.searchHistory = this.searchHistory.slice(0, 10);
            
            this.saveSearchHistory();
        }
        
        clearSearchHistory() {
            this.searchHistory = [];
            this.saveSearchHistory();
            this.hideSearchSuggestions();
        }
        
        showSearchSuggestions(currentQuery = '') {
            const dropdown = document.getElementById('searchSuggestions');
            const list = document.getElementById('searchSuggestionsList');
            
            if (!dropdown || !list) return;
            
            // Filter history based on current query
            let filteredHistory = this.searchHistory;
            if (currentQuery && currentQuery.length > 0) {
                filteredHistory = this.searchHistory.filter(item => 
                    item.query.toLowerCase().includes(currentQuery.toLowerCase())
                );
            }
            
            if (filteredHistory.length === 0) {
                list.innerHTML = '<div class="no-suggestions">No recent searches</div>';
            } else {
                list.innerHTML = filteredHistory.map(item => `
                    <div class="search-suggestion-item" data-query="${this.escapeHtml(item.query)}">
                        <i class="mdi mdi-history"></i>
                        <span class="search-suggestion-text">${this.escapeHtml(item.query)}</span>
                        ${item.count > 0 ? `<span class="search-suggestion-count">${item.count} results</span>` : ''}
                    </div>
                `).join('');
                
                // Add click handlers to suggestions
                list.querySelectorAll('.search-suggestion-item').forEach(item => {
                    item.addEventListener('click', () => {
                        const query = item.getAttribute('data-query');
                        document.getElementById('searchConversations').value = query;
                        this.filterConversations(query);
                        this.hideSearchSuggestions();
                    });
                });
            }
            
            dropdown.style.display = 'block';
        }
        
        hideSearchSuggestions() {
            const dropdown = document.getElementById('searchSuggestions');
            if (dropdown) {
                dropdown.style.display = 'none';
            }
        }
        
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        updateDraftIndicator(conversationId) {
            if (!conversationId) return;

            const item = document.querySelector(`[data-conversation-id="${conversationId}"]`);
            if (!item) return;

            const previewEl = item.querySelector('.conversation-preview');
            if (!previewEl) return;

            const convId = String(conversationId);
            const hasDraft = this.drafts[convId];
            const conversation = this.conversations.find(c => c.id == conversationId);

            // Only show "Draft:" if this is NOT the active conversation
            if (hasDraft && this.activeConversation != conversationId) {
                previewEl.innerHTML = `<span style="color: #28a745; font-weight: 500;">Draft: </span>${this.drafts[convId]}`;
            } else if (conversation) {
                previewEl.textContent = conversation.preview || 'No messages yet';
            }
        }

        /* ---------- Draft Helper Methods (DRY) ---------- */

        getMessageInput() {
            return document.getElementById('messageInput');
        }

        saveCurrentDraftAndClearPendingTimers() {
            // Clear any pending draft save to prevent race conditions
            if (this.draftSaveTimeout) {
                clearTimeout(this.draftSaveTimeout);
                this.draftSaveTimeout = null;
            }

            // Save draft of current conversation before switching
            if (this.activeConversation) {
                const input = this.getMessageInput();
                if (input && input.value) {
                    this.saveDraft(this.activeConversation, input.value);
                }
            }
        }

        clearInputBox() {
            const input = this.getMessageInput();
            if (input) {
                input.value = '';
                input.style.height = 'auto';
            }
        }

        restoreDraftToInput(conversationId) {
            const draft = this.getDraft(conversationId);
            const input = this.getMessageInput();

            if (input) {
                input.value = draft || '';

                // Auto-resize textarea if draft exists
                if (draft) {
                    input.style.height = 'auto';
                    input.style.height = input.scrollHeight + 'px';
                } else {
                    input.style.height = 'auto';
                }
            }
        }

        async loadCurrentUser() {
            try {
                const response = await fetch('/api/user');
                if (response.ok) {
                    const user = await response.json();
                    this.currentUserId = user.id;
                    this.currentUserRole = user.roles && user.roles.length > 0 ? user.roles[0].name : null;
                    console.log('Current user loaded:', { id: this.currentUserId, role: this.currentUserRole });
                } else {
                    console.error('Failed to load current user: Response not OK');
                }
            } catch (error) {
                console.error('Failed to load current user:', error);
            }
        }


        /* ---------- Initial data over HTTP (kept) ---------- */

        async loadChannels() {
            try {
                const res = await fetch('/conversations/api/channels');
                const data = await res.json();
                if (data.success) {
                    this.channels = data.channels;
                    this.renderChannelTabs();
                    // if (this.channels.length > 0) this.selectChannel(this.channels[0].id);
                    if (this.channels.length > 0) this.selectChannel(0);

                }
            } catch (e) { console.error(e); }
        }

        renderChannelTabs() {
            const tabsContainer = document.getElementById('channelTabs');
            if (this.channels.length === 0) {
                tabsContainer.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-content">
                            <i class="mdi mdi-message-outline mdi-48px text-muted mb-3"></i>
                            <h5 class="text-muted">No channels available</h5>
                            <p class="text-muted mb-3">No channels have been configured yet. Sync with Chatwoot to import channels and conversations.</p>
                            <button class="btn btn-primary" onclick="syncChannelsAndConversations()">
                                <i class="mdi mdi-sync"></i> Sync Channels & Conversations
                            </button>
                        </div>
                    </div>
                `;
                return;
            }
            // tabsContainer.innerHTML += `<div class="channel-tab" data-channel-id="0">
            //         <i class="channel-icon mdi mdi-message-outline"></i>
            //         <span>All</span>
            //         <span class="channel-count">
            //              ${this.allConversations.length}
            //         </span>
            //     </div>`;
            tabsContainer.innerHTML += this.channels.map(channel => `
                <div class="channel-tab" data-channel-id="${channel.id}">
                    <i class="channel-icon mdi ${channel.icon}"></i>
                    <span>${channel.name}</span>
                    ${channel.count > 0 ? `<span class="channel-count">${channel.count}</span>` : ''}
                </div>
            `).join('');
        }

        async selectChannel(channelId) {
            const previousConversationId = this.activeConversation;

            // Save current draft and clear timers (DRY helper)
            this.saveCurrentDraftAndClearPendingTimers();

            emptyMessageInput();
            document.querySelectorAll('.channel-tab').forEach(t => t.classList.remove('active'));
            document.querySelector(`[data-channel-id="${channelId}"]`)?.classList.add('active');

            // Clear active conversation when switching channels
            this.activeConversation = null;
            this.activeConversationClientId = null;
            this.leaveRealtimeChannels();
            this.clearChatInterface();

            // Update previous conversation's preview to show draft
            if (previousConversationId) {
                this.updateDraftIndicator(previousConversationId);
            }

            // Clear search when changing channels
            this.clearSearch();

            this.currentChannel = channelId;
            await this.loadConversations(channelId);
        }

        async loadConversations(channelId, filter = null) {
            emptyMessageInput();
             if ($(window).width() < 768) {
                   // 768 se chhoti screen
                $(".conversations-sidebar").show();
                $(".chat-messages-area").hide();

                 }else{
                    $('#conversationsList').show();
                    $('.welcome-container').show();
                 }

            // Use provided filter or current filter
            const activeFilter = filter || this.currentFilter;

            const container = document.getElementById('conversationsContainer');
            container.innerHTML = '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading conversations...</div>';
            try {
                // Load ALL conversations once (no filter parameter)
                const url = `/conversations/api/channel/${channelId}/conversations?filter=all`;
                const res = await fetch(url);
                const data = await res.json();
                if (data.success) {
                    // Store all conversations
                    this.allConversations = data.conversations;

                    // Apply frontend filter
                    this.applyFilter(activeFilter);

                    // Auto-select conversation from URL if present
                    await this.autoSelectConversationFromURL();
                } else {
                    container.innerHTML = '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading conversations</h6></div>';
                }
            } catch (e) {
                container.innerHTML = '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading conversations</h6></div>';
            }
        }

        /**
         * Apply filter to conversations on frontend (DRY method)
         */
        applyFilter(filter) {
            console.log('applyFilter called:', {
                filter,
                currentUserId: this.currentUserId,
                allConversationsCount: this.allConversations?.length
            });

            if (!this.allConversations || this.allConversations.length === 0) {
                this.conversations = [];
                this.updateFilterCounts(); // Update counts to 0 before returning
                this.renderConversations();
                return;
            }

            // Safety check: If filtering by 'mine' but currentUserId not loaded yet, show all
            if (filter === 'mine' && !this.currentUserId) {
                console.warn('Filtering by "mine" but currentUserId not loaded yet. Showing all conversations.');
                this.conversations = [...this.allConversations];
                this.renderConversations();
                return;
            }

            // Filter conversations based on selected filter
            switch (filter) {
                case 'mine':
                    this.conversations = this.allConversations.filter(c =>
                        c.assigned_agent_id && c.assigned_agent_id === this.currentUserId
                    );
                    break;

                case 'unassigned':
                    this.conversations = this.allConversations.filter(c =>
                        !c.assigned_agent_id
                    );
                    break;

                case 'unread':
                    this.conversations = this.allConversations.filter(c =>
                        c.unread_count > 0
                    );
                    break;

                case 'missed':
                    // Show conversations where customer is waiting for response (last message > 30 minutes)
                    // A conversation is "missed" if:
                    // 1. Last message is old (30+ minutes)
                    // 2. Last message was FROM the customer (incoming)
                    // 3. Either unassigned OR assigned (regardless of read status)
                    this.conversations = this.allConversations.filter(c => {
                        // Use last_message_at (actual message time) instead of last_activity (which updates on read)
                        const messageTime = c.last_message_at || c.last_activity;

                        if (!messageTime) {
                            console.warn('Conversation missing last_message_at and last_activity:', c);
                            return false;
                        }

                        const lastMessageDate = new Date(messageTime);
                        const now = new Date();
                        const diffTime = Math.abs(now - lastMessageDate);
                        const diffMinutes = Math.ceil(diffTime / (1000 * 60));

                        const isOldEnough = diffMinutes > 30; // Last message was more than 30 minutes ago

                        // Check if last message was from customer (incoming)
                        // If last message is 'incoming' = customer sent it, we need to reply
                        // If last message is 'outgoing' = agent already replied, not missed
                        const lastMessageFromCustomer = c.last_message_type === 'incoming';

                        const isMissed = isOldEnough && lastMessageFromCustomer;

                        // Debug logging for first few conversations
                        if (this.allConversations.indexOf(c) < 3) {
                            console.log('Missed filter check:', {
                                id: c.id,
                                contact: c.contact?.name,
                                last_message_at: messageTime,
                                last_message_type: c.last_message_type,
                                diffMinutes,
                                isOldEnough,
                                lastMessageFromCustomer,
                                assigned_agent_id: c.assigned_agent_id,
                                unread_count: c.unread_count,
                                isMissed
                            });
                        }

                        // Missed = last message is old (30+ min) AND last message was from customer
                        // This means customer is waiting for agent reply, regardless of read status
                        return isMissed;
                    });
                    break;

                case 'all':
                default:
                    this.conversations = [...this.allConversations];
                    break;
            }

            console.log('Filter result:', {
                filter,
                filteredCount: this.conversations.length,
                totalCount: this.allConversations.length
            });

            // Update filter counts
            this.updateFilterCounts();

            this.renderConversations();
        }

        /**
         * Update filter counts for all tabs
         */
        updateFilterCounts() {
            if (!this.allConversations || this.allConversations.length === 0) {
                document.querySelector('.mine-count').textContent = '0';
                document.querySelector('.unassigned-count').textContent = '0';
                document.querySelector('.unread-count').textContent = '0';
                document.querySelector('.missed-count').textContent = '0';
                document.querySelector('.all-count').textContent = '0';
                return;
            }

            // Count conversations for 'mine' filter
            const mineCount = this.allConversations.filter(c =>
                c.assigned_agent_id && c.assigned_agent_id === this.currentUserId
            ).length;

            // Count conversations for 'unassigned' filter
            const unassignedCount = this.allConversations.filter(c =>
                !c.assigned_agent_id
            ).length;

            // Count conversations for 'unread' filter
            const unreadCount = this.allConversations.filter(c =>
                c.unread_count > 0
            ).length;

            // Count conversations for 'missed' filter (same logic as applyFilter)
            const missedCount = this.allConversations.filter(c => {
                const messageTime = c.last_message_at || c.last_activity;
                if (!messageTime) return false;

                const now = new Date();
                const lastMessageTime = new Date(messageTime);
                const diffMinutes = (now - lastMessageTime) / 1000 / 60;
                const isOldEnough = diffMinutes >= 30;
                const lastMessageFromCustomer = c.last_message_type === 'incoming';
                return isOldEnough && lastMessageFromCustomer;
            }).length;

            // Count all conversations
            const allCount = this.allConversations.length;

            // Update the count badges in UI
            document.querySelector('.mine-count').textContent = mineCount;
            document.querySelector('.unassigned-count').textContent = unassignedCount;
            document.querySelector('.unread-count').textContent = unreadCount;
            document.querySelector('.missed-count').textContent = missedCount;
            document.querySelector('.all-count').textContent = allCount;
        }

        renderConversations() {
            console.log('🎨 Rendering conversations...', this.conversations.length);
            const container = document.getElementById('conversationsContainer');
            if (this.conversations.length === 0) {
                const filterText = this.currentFilter === 'mine' ? 'assigned to you' :
                                 this.currentFilter === 'unassigned' ? 'unassigned' :
                                 this.currentFilter === 'unread' ? 'with unread messages' :
                                 this.currentFilter === 'missed' ? 'where customers are waiting for reply (30+ minutes)' :
                                 'in this channel';
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="mdi mdi-message-outline"></i>
                        <h6>No conversations</h6>
                        <p>No conversations ${filterText}</p>
                    </div>`;
                return;
            }

            // Check if user is agent (hide assign agent for agents)
            const isAgent = this.currentUserRole === 'agent';

            // Debug: Log conversations with labels
            const conversationsWithLabels = this.conversations.filter(c => c.labels && c.labels.length > 0);
            if (conversationsWithLabels.length > 0) {
                console.log('🏷️ Conversations with labels:', conversationsWithLabels.map(c => ({
                    id: c.id,
                    name: c.contact.name,
                    labels: c.labels
                })));
            }

            container.innerHTML = this.conversations.map(c => {
                const isAssignedToMe = c.assigned_agent_id && c.assigned_agent_id === this.currentUserId;
                const isUnassigned = !c.assigned_agent_id;
                const assignmentClass = isAssignedToMe ? 'assigned-to-me' : (isUnassigned ? 'unassigned' : 'assigned-to-other');

                // Build menu items based on role
                let menuItems = '';

                // Assign agent menu item (only for super_admin and admin)
                if (!isAgent) {
                    menuItems += `
                        <button class="conversation-menu-item" onclick="event.stopPropagation(); openAssignAgentModal(${c.id})">
                            <i class="mdi mdi-account-plus"></i>
                            <span>Assign agent</span>
                        </button>
                    `;
                }

                // Assign tag menu item (for all users)
                menuItems += `
                    <button class="conversation-menu-item" onclick="event.stopPropagation(); openAssignTagsModal(${c.id})">
                        <i class="mdi mdi-tag"></i>
                        <span>Assign tag</span>
                    </button>
                `;

                // Assign label menu item (for all users)
                menuItems += `
                    <button class="conversation-menu-item" onclick="event.stopPropagation(); openAssignLabelsModal(${c.id})">
                        <i class="mdi mdi-label"></i>
                        <span>Assign label</span>
                    </button>
                `;

                    // if channel is 0 then channel name get current screen channel name
                    let currnetChannelID = this.currentChannel == 0 ;
                    let channelName = '';
                        if(currnetChannelID) {
                            channelName = c.channel.name;
                        }
                // Check if this conversation has a draft (only show if NOT active)
                const convId = String(c.id);
                const draft = this.drafts[convId];
                const showDraft = draft && this.activeConversation != c.id;
                const preview = showDraft ? `<span style="color: #28a745; font-weight: 500;">Draft: </span>${draft}` : (c.preview || 'No messages yet');

                return `
                <div class="conversation-item ${assignmentClass}" data-conversation-id="${c.id}">
                    <div class="conversation-avatar">
                        ${c.contact.avatar ? `<img src="${c.contact.avatar}" alt="Avatar">` : this.getInitials(c.contact.name)}
                    </div>
                    <div class="conversation-details">
                        <small class="conversation-channel text-muted">${channelName}</small>
                        <h6 class="conversation-name">${c.contact.name}</h6>
                        <p class="conversation-preview">${preview}</p>
                        ${!isUnassigned && !isAssignedToMe ? `<small class="assigned-agent">Assigned to: ${c.assigned_agent_name}</small>` : ''}
                        ${c.tags && c.tags.length > 0 ? `
                            <div class="conversation-tags">
                                ${c.tags.map(tag => `
                                    <span class="conversation-tag-icon" style="background-color: ${tag.color};" title="${tag.name}">
                                        <i class="mdi mdi-tag"></i>
                                        <span class="conversation-tag-name">${tag.name}</span>
                                    </span>
                                `).join('')}
                            </div>
                        ` : ''}
                        ${c.labels && c.labels.length > 0 ? `
                            <div class="conversation-labels">
                                ${c.labels.map(label => `
                                    <span class="conversation-label-badge" style="background-color: ${label.color};" title="${label.name} (${label.is_global ? 'Global' : 'Individual'})">
                                        <i class="mdi mdi-label"></i>
                                        <span class="label-name">${label.name}</span>
                                    </span>
                                `).join('')}
                            </div>
                        ` : ''}
                    </div>
                    <div class="conversation-meta">
                        <span class="conversation-time">${this.formatTime(c.last_activity)}</span>
                        <div class="conversation-status">
                            ${c.unread_count > 0 ? `<span class="unread-count">${c.unread_count}</span>` : ''}
                            ${isAssignedToMe && this.currentFilter !== 'mine' ? '<i class="mdi mdi-account-check assignment-indicator" title="Assigned to me"></i>' : ''}
                            ${isUnassigned ? '<i class="mdi mdi-account-question assignment-indicator unassigned" title="Unassigned"></i>' : ''}
                            <div class="conversation-menu">
                                <button class="conversation-menu-btn" onclick="event.stopPropagation(); toggleConversationMenu(${c.id})" title="More actions">
                                    <i class="mdi mdi-dots-vertical"></i>
                                </button>
                                <div class="conversation-menu-dropdown" id="menu-${c.id}">
                                    ${menuItems}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            }).join('');
            
            // Re-apply search filtering if there's an active search
            if (this.currentSearchQuery && this.currentSearchQuery.length >= 2) {
                this.reapplySearchFilter();
            }
        }
        
        /**
         * Re-apply search filtering to already rendered conversations
         * Called after renderConversations() to maintain search state
         */
        reapplySearchFilter() {
            if (!this.currentSearchQuery || this.currentSearchQuery.length < 2) {
                return;
            }
            
            const q = this.currentSearchQuery.toLowerCase();
            let visibleCount = 0;
            let clientMatches = 0;
            
            document.querySelectorAll('.conversation-item').forEach(item => {
                // Get conversation ID to search in stored data
                const conversationId = item.getAttribute('data-conversation-id');
                const conversation = this.allConversations.find(c => c.id == conversationId);
                
                // Extract searchable text from DOM
                const name = item.querySelector('.conversation-name')?.textContent.toLowerCase() || '';
                const channel = item.querySelector('.conversation-channel')?.textContent.toLowerCase() || '';
                
                // Get preview from DOM, but ALSO check the original conversation data
                // This ensures we search in the original preview even if it's been modified by draft indicator
                const previewFromDOM = item.querySelector('.conversation-preview')?.textContent.toLowerCase() || '';
                const previewFromData = conversation?.preview?.toLowerCase() || '';
                
                // Search in tags
                const tags = Array.from(item.querySelectorAll('.conversation-tag-name'))
                    .map(t => t.textContent.toLowerCase()).join(' ');
                
                // Search in labels
                const labels = Array.from(item.querySelectorAll('.label-name'))
                    .map(l => l.textContent.toLowerCase()).join(' ');
                
                // Add email and phone from conversation data
                const email = conversation?.contact?.email?.toLowerCase() || '';
                const phone = conversation?.contact?.phone?.toLowerCase() || '';
                
                // Combine all searchable text - include BOTH preview sources to handle draft changes
                const searchableText = `${name} ${previewFromDOM} ${previewFromData} ${channel} ${tags} ${labels} ${email} ${phone}`;
                
                // Check if matches
                const matches = searchableText.includes(q);
                
                // Also check if this conversation has server-match class (from deep search)
                const isServerMatch = item.classList.contains('server-match');
                
                // Show/hide conversation and maintain match classes
                if (matches || isServerMatch) {
                    item.style.display = 'flex';
                    visibleCount++;
                    
                    // Add client-match class if matches and not already marked as server-match
                    if (matches && !isServerMatch) {
                        item.classList.add('client-match');
                    }
                } else {
                    item.style.display = 'none';
                    // Don't remove classes, just hide
                }
            });
            
            // Search filter re-applied successfully
            
            // Update or maintain the search indicator
            const existingIndicator = document.querySelector('.search-status-indicator');
            if (existingIndicator && visibleCount > 0) {
                // Update the indicator with current counts
                clientMatches = document.querySelectorAll('.conversation-item.client-match:not([style*="none"])').length;
                const serverOnlyMatches = document.querySelectorAll('.conversation-item.server-match:not(.client-match):not([style*="none"])').length;
                
                existingIndicator.innerHTML = `
                    <div class="d-flex align-items-center justify-content-between p-2 bg-light border-bottom">
                        <span>
                            <i class="mdi mdi-magnify"></i>
                            <strong>${visibleCount}</strong> result${visibleCount !== 1 ? 's' : ''} for "${this.currentSearchQuery}"
                        </span>
                        <span class="text-muted" style="font-size: 0.85rem;">
                            ${clientMatches} in names/tags${serverOnlyMatches > 0 ? `, ${serverOnlyMatches} in messages` : ''}
                        </span>
                    </div>
                `;
            }
        }

        async selectConversation(conversationId) {
             // current active conversation call again then return
             if (this.activeConversation == conversationId) {
                return;
            }

            // Prevent rapid switching issues - return if already selecting
            if (this.isSwitchingConversation) return;

            this.isSwitchingConversation = true;
            const previousConversationId = this.activeConversation;

            // Save current draft and clear timers (DRY helper)
            this.saveCurrentDraftAndClearPendingTimers();

            // IMMEDIATE UI UPDATES - Clear old content instantly
            this.clearMessagesAndShowLoading();
            this.hideTyping(); // Clear any typing indicators immediately
            this.clearInputBox(); // Clear input box immediately (DRY helper)

            // Update sidebar selection
            document.querySelectorAll('.conversation-item').forEach(i => i.classList.remove('active'));
            document.querySelector(`[data-conversation-id="${conversationId}"]`)?.classList.add('active');

            // Update active conversation BEFORE loading draft
            this.activeConversation = conversationId;

            // Expose to window for global notification system
            window.activeConversationId = conversationId;

            // Update previous conversation's preview to show draft
            if (previousConversationId && previousConversationId != conversationId) {
                this.updateDraftIndicator(previousConversationId);
            }

            // Update new conversation's preview to hide draft
            this.updateDraftIndicator(conversationId);
            
            // Re-apply search filter if there's an active search to maintain visibility
            if (this.currentSearchQuery && this.currentSearchQuery.length >= 2) {
                setTimeout(() => {
                    this.reapplySearchFilter();
                }, 100); // Small delay to ensure DOM updates are complete
            }

            // Unsubscribe from previous channels
            this.leaveRealtimeChannels();

            // Subscribe to this conversation's channels
            this.joinRealtimeChannels(conversationId);

            // Load messages and check assignment status
            await this.loadMessages(conversationId);
            await this.checkAssignmentStatus(conversationId);
            this.showChatInterface();

            // Update notification toggle state
            this.updateNotificationToggle(conversationId);

            // Restore draft for the selected conversation (DRY helper)
            this.restoreDraftToInput(conversationId);

            // Allow switching again
            this.isSwitchingConversation = false;
        }

        clearMessagesAndShowLoading() {
            const messagesContainer = document.getElementById('messagesContainer');
            if (messagesContainer) {
            messagesContainer.innerHTML = '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading messages...</div>';
                messagesContainer.classList.remove('d-none');
            }

            // Show chat header immediately
            const chatHeader = document.getElementById('chatHeader');
            if (chatHeader) {
                chatHeader.style.display = 'flex';
            }

            // Hide welcome container
            const welcomeContainer = document.getElementById('welcomeContainer');
            if (welcomeContainer) {
                welcomeContainer.classList.add('d-none');
            }
        }

        async loadMessages(conversationId) {
            const messagesContainer = document.getElementById('messagesContainer');

            try {
                const res = await fetch(`/conversations/api/conversation/${conversationId}/messages`);
                const data = await res.json();
                if (data.success) {
                    // Update header first (fast operation)
                    this.updateChatHeader(data.conversation);

                    // Render messages (with search highlighting if applicable)
                    this.renderMessages(data.messages);

                    // Mark as read (non-blocking)
                    this.markConversationAsRead(conversationId);

                    // Sync message statuses asynchronously without blocking
                    if(data.conversation.channel.type == 'whatsapp') {
                        // Delay sync to not block UI - only if still on same conversation
                        setTimeout(() => {
                            if (this.activeConversation == conversationId) {
                                this.syncMessageStatuses(conversationId);
                            }
                        }, 1000);
                    }
                } else {
                    messagesContainer.innerHTML = '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
                }
            } catch (e) {
                messagesContainer.innerHTML = '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
            }
        }

        async syncMessageStatuses(conversationId) {
            // Only sync if we're still on this conversation
            if (this.activeConversation != conversationId) return;

            try {
                const res = await fetch(`/conversations/api/conversation/${conversationId}/sync-message-statuses`);
                const data = await res.json();

                if (data.success && data.updated_count > 0) {
                    // Only reload messages if still on same conversation
                    if (this.activeConversation != conversationId) return;

                    // Reload messages to show updated statuses
                    const messagesRes = await fetch(`/conversations/api/conversation/${conversationId}/messages`);
                    const messagesData = await messagesRes.json();

                    if (messagesData.success && this.activeConversation == conversationId) {
                        this.renderMessages(messagesData.messages);
                    }
                }
            } catch (e) {
                // Don't show error to user, this is a background operation
            }
        }

        renderMessages(messages) {
            const container = document.getElementById('messagesContainer');
            if (messages.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="mdi mdi-message-outline"></i>
                        <h6>No messages</h6>
                        <p>Start a conversation</p>
                    </div>`;
                return;
            }

            // Use array for better performance than string concatenation
            const htmlParts = [];
            let lastDate = null;

            // Pre-calculate today and yesterday once
            const today = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
            const todayString = today.toDateString();
            const yesterday = new Date(today);
            yesterday.setDate(yesterday.getDate() - 1);
            const yesterdayString = yesterday.toDateString();

            messages.forEach(m => {
                // Get date in IST
                const messageDate = new Date(m.created_at);
                const istDate = new Date(messageDate.toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
                const dateString = istDate.toDateString();

                // Add date separator if date changed
                if (lastDate !== dateString) {
                    let dateDisplay;
                    if (dateString === todayString) {
                        dateDisplay = 'Today';
                    } else if (dateString === yesterdayString) {
                        dateDisplay = 'Yesterday';
                    } else {
                        dateDisplay = istDate.toLocaleDateString('en-GB', {
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric'
                        });
                    }

                    htmlParts.push(`
                        <div class="date-separator">
                            <div class="date-separator-line"></div>
                            <span class="date-separator-text">${dateDisplay}</span>
                            <div class="date-separator-line"></div>
                        </div>
                    `);
                    lastDate = dateString;
                }

                // Add message
                const messageStatus = m.status || (m.message_type === 'outgoing' ? 'sent' : null);
                
                // Highlight search terms in message content if there's an active search
                let messageContent = m.content;
                if (this.currentSearchQuery && this.currentSearchQuery.length >= 2) {
                    messageContent = this.highlightSearchTerms(m.content, this.currentSearchQuery);
                }

                htmlParts.push(`
                    <div class="message-item ${m.message_type}">
                        <div class="message-avatar">${this.getInitials(m.sender.name)}</div>
                        <div class="message-content">
                            <div class="message-bubble">
                                <div class="message-text">${messageContent}</div>
                                <div class="message-time">
                                    ${this.formatTime(m.created_at)}
                                    ${m.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus) : ''}
                        </div>
                    </div>
                        </div>
                    </div>
                `);
            });

            // Single DOM update is much faster
            container.innerHTML = htmlParts.join('');

            // Smooth scroll to bottom (or to first highlighted message if search is active)
            requestAnimationFrame(() => {
                if (this.currentSearchQuery && this.currentSearchQuery.length >= 2) {
                    // Scroll to first highlighted message
                    const firstHighlight = container.querySelector('mark');
                    if (firstHighlight) {
                        firstHighlight.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        container.scrollTop = container.scrollHeight;
                    }
                } else {
                    container.scrollTop = container.scrollHeight;
                }
            });
        }
        
        /**
         * Highlight search terms in text
         * @param {string} text - The text to highlight
         * @param {string} searchQuery - The search query
         * @returns {string} - HTML with highlighted terms
         */
        highlightSearchTerms(text, searchQuery) {
            if (!text || !searchQuery) return text;
            
            // Escape special regex characters in search query
            const escapedQuery = searchQuery.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            
            // Create regex for case-insensitive matching
            const regex = new RegExp(`(${escapedQuery})`, 'gi');
            
            // Replace matches with highlighted version
            return text.replace(regex, '<mark class="search-highlight">$1</mark>');
        }

        async checkAssignmentStatus(conversationId) {
            try {
                const response = await fetch(`/conversations/api/conversation/${conversationId}/assignment-status`);
                const data = await response.json();
                console.log('assignment status', data);
                if (data.success) {
                    this.updateAssignmentUI(data);
                }
            } catch (error) {
                console.error('Error checking assignment status:', error);
            }
        }

        updateAssignmentUI(assignmentData) {
            const assignBtn = document.getElementById('assignToMeBtn');
            const messageInputArea = document.getElementById('messageInputArea');
            const sendButton = document.getElementById('sendButton');

            if (assignmentData.requires_assignment) {
                // Conversation is assigned to someone else
                assignBtn.style.display = 'inline-block';
                messageInputArea.style.display = 'none';
                assignBtn.innerHTML = `<i class="mdi mdi-account-plus"></i>`;

                // Disable send buttons
                if (sendButton) sendButton.disabled = true;
            } else {
                // Conversation is assigned to current user or unassigned
                assignBtn.style.display = 'none';
                messageInputArea.style.display = 'block';

                // Enable send buttons
                if (sendButton) sendButton.disabled = false;
            }
        }

        updateChatHeader(conversation) {
            // Batch DOM updates for better performance
            const contactName = document.getElementById('contactName');
            const contactPhoneEmail = document.getElementById('contactPhoneEmail');
            const aiFollowupToggle = document.getElementById('aiFollowupToggle');
            const aiConversationToggle = document.getElementById('aiConversationToggle');
            const avatarImg = document.getElementById('contactAvatar');
            const avatarPlaceholder = document.getElementById('avatarPlaceholder');

            // Store client ID
            this.activeConversationClientId = conversation.contact.id;

            // Update contact name
            if (contactName) contactName.textContent = conversation.contact.name;

            // Update toggles
            if (aiFollowupToggle) aiFollowupToggle.checked = conversation.contact.ai_followup;
            if (aiConversationToggle) aiConversationToggle.checked = conversation.contact.is_ai_active;

            // Update contact info (phone/email)
            if (contactPhoneEmail) {
                let phoneEmailText = '';
                if (conversation.contact.phone && conversation.contact.email) {
                    phoneEmailText = conversation.contact.phone + ' | ' + conversation.contact.email;
                } else if (conversation.contact.phone) {
                    phoneEmailText = conversation.contact.phone;
                } else if (conversation.contact.email) {
                    phoneEmailText = conversation.contact.email;
                }
                contactPhoneEmail.textContent = phoneEmailText;
            }

            // Update avatar
            if (avatarImg && avatarPlaceholder) {
            if (conversation.contact.avatar) {
                avatarImg.src = conversation.contact.avatar;
                avatarImg.style.display = 'block';
                avatarPlaceholder.style.display = 'none';
            } else {
                avatarImg.style.display = 'none';
                avatarPlaceholder.style.display = 'flex';
                avatarPlaceholder.innerHTML = `<i class="mdi mdi-account"></i>`;
                }
            }
        }

        showChatInterface() {
            document.getElementById('chatHeader').style.display = 'flex';
            document.getElementById('messageInputArea').style.display = 'block';

            // Hide welcome container and show messages container
            document.getElementById('welcomeContainer')?.classList.add('d-none');
            document.getElementById('messagesContainer')?.classList.remove('d-none');
        }

        clearChatInterface() {
            // Clear global conversation ID for notification system
            window.activeConversationId = null;

            // Hide chat header and message input
            document.getElementById('chatHeader').style.display = 'none';
            document.getElementById('messageInputArea').style.display = 'none';

            // Show welcome container and hide messages container
            document.getElementById('welcomeContainer')?.classList.remove('d-none');
            document.getElementById('messagesContainer')?.classList.add('d-none');

            // Clear messages container
            const messagesContainer = document.getElementById('messagesContainer');
            if (messagesContainer) {
                messagesContainer.innerHTML = '';
            }

            // Clear any active conversation selection in sidebar
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('active');
            });
        }

        /* ---------- Real-time (Reverb + Echo) ---------- */
        joinGeneralChannels() {
            if (!window.Echo) {
                console.error('Echo is not available');
                return;
            }

            console.log('Joining general channels...');

            // Join a general channel to listen for all conversation updates
            this.conversationListChannel = window.Echo.private('conversation-list')
                .listen('.ConversationUpdated', (e) => {
                    console.log('ConversationUpdated event received:', e);
                    // Update conversation in the sidebar list
                    this.updateConversationInList(e.conversation);
                    // Sync message statuses from Chatwoot (for WhatsApp delivery/read statuses) only for whatsapp channel
                    if(e.conversation.channel.type == 'whatsapp') {
                      setTimeout(() => {
                        this.syncMessageStatuses(e.conversation.id);
                      }, 3000);
                    }
                })
                .listen('.ConversationMessageSent', (e) => {
                    console.log('ConversationMessageSent event received:', e);
                    // Update conversation preview and unread count
                    this.updateConversationInList(e.conversation);
                })
                .error((error) => {
                    console.error('Error joining conversation-list channel:', error);
                });
        }

        joinRealtimeChannels(conversationId) {

             if ($(window).width() < 768) {
                   // 768 se chhoti screen
                $(".conversations-sidebar").hide();
                $(".chat-messages-area").show();
                 }else{
                    $('#conversationsList').show();
                    $('.chat-messages-area').show();
                    $('.welcome-container').hide();
                 }

            if (!window.Echo) {
                console.error('Echo is not available for conversation channels');
                return;
            }

            console.log(`Joining realtime channels for conversation ${conversationId}...`);

            // Private channel: new messages, conversation updates
            this.privateChannel = window.Echo.private(`private-conversation.${conversationId}`)
                .listen('.ConversationMessageSent', (e) => {
                    console.log('ConversationMessageSent event received:', e);
                    this.addMessageToUI(e.message);
                    // If someone else sent it and this conv isn't focused, you could badge the sidebar here
                })
                .listen('.ConversationUpdated', (e) => {
                    console.log('ConversationUpdated event received for conversation:', e);
                    // Update the time and unread in the sidebar item
                    this.updateConversationListMeta(conversationId, e.conversation);
                })
                .error((error) => {
                    console.error(`Error joining private-conversation.${conversationId} channel:`, error);
                });

            // Presence channel: typing + online
            this.presenceChannel = window.Echo.join(`presence-conversation.${conversationId}`)
                .here((users) => {
                    console.log('Users currently in presence channel:', users);
                    // this.setOnlineStatus(users);
                })
                .joining((user) => {
                    console.log('User joining presence channel:', user);
                    // this.setOnlineStatusAdd(user);
                })
                .leaving((user) => {
                    console.log('User leaving presence channel:', user);
                    // this.setOnlineStatusRemove(user);
                })
                .listen('.Typing', (e) => {
                    console.log('Typing event received:', e);
                    this.toggleTyping(e);
                })
                .error((error) => {
                    console.error(`Error joining presence-conversation.${conversationId} channel:`, error);
                });
        }

        leaveRealtimeChannels() {
            if (!window.Echo) return;
            if (this.privateChannel) {
                window.Echo.leave(`private-conversation.${this.activeConversation}`);
                this.privateChannel = null;
            }
            if (this.presenceChannel) {
                window.Echo.leave(`presence-conversation.${this.activeConversation}`);
                this.presenceChannel = null;
            }
            this.hideTyping();
        }

        openAiSummary() {
            $('#aiSummaryModal').modal('show');
            document.getElementById('aiSummaryContent').innerHTML = '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading AI summary...</div>';
            this.generateAiSummary();
        }

       async toggleAiFollowup(checked) {
            let clientId = this.activeConversationClientId;
            let response = await fetch(`{{ url('/crm/clients') }}/${clientId}/toggle-ai-followup`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ checked })
            });
            let data = await response.json();
            if (data.success) {
                document.getElementById('aiFollowupToggle').checked = data.ai_followup;
                this.showTemporaryMessage('AI Followup ' + (data.ai_followup ? 'activated' : 'deactivated') + ' successfully', 'success');
            } else {
                this.showTemporaryMessage('Failed to ' + (checked ? 'activate' : 'deactivate') + ' AI Followup', 'error');
            }
        }

        async toggleAiConversation(checked) {
            let clientId = this.activeConversationClientId;
         let response = await fetch(`{{ url('/crm/clients') }}/${clientId}/toggle-ai`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ checked })
            });

            let data = await response.json();
            if (data.success) {
                document.getElementById('aiConversationToggle').checked = data.is_ai_active;
                this.showTemporaryMessage('AI Conversation ' + (data.is_ai_active ? 'activated' : 'deactivated') + ' successfully', 'success');
            } else {
                this.showTemporaryMessage('Failed to ' + (checked ? 'activate' : 'deactivate') + ' AI Conversation', 'error');
            }
        }

        async toggleGlobalAI(checked) {
            const toggle = document.getElementById('globalAiToggle');
            const originalState = toggle.checked;

            // Show confirmation dialog
            const action = checked ? 'enable' : 'disable';
            const confirmMessage = `Are you sure you want to ${action} AI conversation for ALL clients globally?`;

            if (!confirm(confirmMessage)) {
                // Revert toggle if user cancels
                toggle.checked = !checked;
                return;
            }

            // Disable toggle during API call
            toggle.disabled = true;

            try {
                let response = await fetch(`{{ url('/conversations/api/toggle-global-ai') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ is_ai_active: checked })
                });

                let data = await response.json();

                if (data.success) {
                    this.showTemporaryMessage(
                        `Global AI Conversation ${checked ? 'enabled' : 'disabled'} successfully!.`,
                        'success'
                    );

                    // Update the individual conversation toggle if a conversation is active
                    if (this.activeConversation && document.getElementById('aiConversationToggle')) {
                        document.getElementById('aiConversationToggle').checked = checked;
                    }
                } else {
                    // Revert toggle on error
                    toggle.checked = !checked;
                    this.showTemporaryMessage('Failed to update global AI setting: ' + (data.error || 'Unknown error'), 'error');
                }
            } catch (error) {
                console.error('Error toggling global AI:', error);
                // Revert toggle on error
                toggle.checked = !checked;
                this.showTemporaryMessage('Error updating global AI setting', 'error');
            } finally {
                // Re-enable toggle
                toggle.disabled = false;
            }
        }

        async loadGlobalAIState() {
            try {
                // Get the current state from any client (we'll use the most common state)
                const response = await fetch('{{ url('/conversations/api/global-ai-state') }}');
                const data = await response.json();

                if (data.success) {
                    const toggle = document.getElementById('globalAiToggle');
                    if (toggle) {
                        // Set toggle based on majority state (if most clients have AI enabled)
                        toggle.checked = data.is_ai_active;
                    }
                }
            } catch (error) {
                console.error('Error loading global AI state:', error);
                // Default to checked (enabled) on error
            }
        }

        // Update notification toggle state based on localStorage
        updateNotificationToggle(conversationId) {
            const toggle = document.getElementById('notificationToggle');
            if (toggle && window.notificationControls) {
                const isMuted = window.notificationControls.isMuted(conversationId);
                toggle.checked = !isMuted; // Checked = notifications ON, Unchecked = notifications OFF
            }
        }

        // Toggle notification for current conversation
        toggleNotification(enabled) {
            if (!this.activeConversation || !window.notificationControls) return;

            if (enabled) {
                // Enable notifications (unmute)
                window.notificationControls.unmute(this.activeConversation);
                this.showTemporaryMessage('Notifications enabled for this conversation', 'success');
            } else {
                // Disable notifications (mute)
                window.notificationControls.mute(this.activeConversation);
                this.showTemporaryMessage('Notifications muted for this conversation', 'info');
            }
        }

        handleGotoClientDetail(clientId) {
            //new tab
            window.open(`{{ url('/crm/clients') }}/${clientId}`, '_blank');
            // window.location.href = `{{ url('/crm/clients') }}/${clientId}`;
        }

        /* ---------- DOM events ---------- */
        bindDomEvents() {
            // Assign to Me button
            document.getElementById('assignToMeBtn')?.addEventListener('click', () => {
                this.assignConversationToMe();
            });

            // AI Summary button
            document.getElementById('aiSummaryBtn')?.addEventListener('click', () => {
                this.openAiSummary();
            });

            // AI Followup Toggle
            document.getElementById('aiFollowupToggle')?.addEventListener('change', (e) => {
                this.toggleAiFollowup(e.target.checked);
            });

            // AI Followup Toggle
            document.getElementById('contactName')?.addEventListener('click', (e) => {
                this.handleGotoClientDetail(this.activeConversationClientId);
            });

            // AI Conversation Toggle
            document.getElementById('aiConversationToggle')?.addEventListener('change', (e) => {
                this.toggleAiConversation(e.target.checked);
            });

            // Notification Toggle
            document.getElementById('notificationToggle')?.addEventListener('change', (e) => {
                this.toggleNotification(e.target.checked);
            });

            // Global AI Toggle
            document.getElementById('globalAiToggle')?.addEventListener('change', (e) => {
                this.toggleGlobalAI(e.target.checked);
            });

            document.addEventListener('click', (e) => {
                const tab = e.target.closest('.channel-tab');
                if (tab) this.selectChannel(tab.dataset.channelId);
                const item = e.target.closest('.conversation-item');
                if (item) this.selectConversation(item.dataset.conversationId);
                // Handle filter tab clicks
                const filterTab = e.target.closest('[data-bs-target]');
                if (filterTab && filterTab.closest('#filterTabs')) {
                    const target = filterTab.getAttribute('data-bs-target');
                    if (target === '#mine') this.setFilter('mine');
                    else if (target === '#unassigned') this.setFilter('unassigned');
                    else if (target === '#unread') this.setFilter('unread');
                    else if (target === '#missed') this.setFilter('missed');
                    else if (target === '#all') this.setFilter('all');
                }
            });

            const searchInput = document.getElementById('searchConversations');
            
            // Search input event
            searchInput.addEventListener('input', (e) => {
                this.filterConversations(e.target.value);
            });
            
            // Show suggestions on focus
            searchInput.addEventListener('focus', () => {
                if (searchInput.value.length === 0) {
                    this.showSearchSuggestions();
                }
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

            document.getElementById('sendButton').addEventListener('click', () => this.sendMessage());

            const input = document.getElementById('messageInput');
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            input.addEventListener('input', () => {
                this.handleTyping(true);
                // Save draft with debouncing
                this.handleDraftSave();
                // Auto-resize textarea
                this.autoResizeTextarea(input);
            });
            input.addEventListener('blur', () => this.handleTyping(false));
        }

        handleDraftSave() {
            // Debounce draft saving to avoid excessive localStorage writes
            clearTimeout(this.draftSaveTimeout);
            this.draftSaveTimeout = setTimeout(() => {
                // Double check we're not in the middle of switching
                if (this.activeConversation && !this.isSwitchingConversation) {
                    const input = this.getMessageInput(); // Use DRY helper
                    if (input) {
                        const conversationId = this.activeConversation; // Store ID before async operations
                        this.saveDraft(conversationId, input.value);
                    }
                }
            }, 500); // Save after 500ms of no typing
        }

        autoResizeTextarea(textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 150) + 'px'; // Max height 150px
        }

        /* ---------- Filter Management ---------- */

        /**
         * Update filter tab UI to show which filter is active
         */
        updateFilterTabUI(filter) {
            document.querySelectorAll('#filterTabs .nav-link').forEach(tab => {
                tab.classList.remove('active');
                tab.setAttribute('aria-selected', 'false');
            });

            const activeTab = document.getElementById(`${filter}-tab`);
            if (activeTab) {
                activeTab.classList.add('active');
                activeTab.setAttribute('aria-selected', 'true');
            }
        }

        async setFilter(filter) {
            if (this.currentFilter === filter) return; // No change needed

            const previousConversationId = this.activeConversation;

            // Save current draft and clear timers (DRY helper)
            this.saveCurrentDraftAndClearPendingTimers();

            this.currentFilter = filter;

            // Update tab UI
            this.updateFilterTabUI(filter);

            // Clear active conversation and show welcome message
            this.activeConversation = null;
            this.activeConversationClientId = null;
            // this.leaveRealtimeChannels();
            this.clearChatInterface();

            // Update previous conversation's preview to show draft
            if (previousConversationId) {
                this.updateDraftIndicator(previousConversationId);
            }

            // Clear search when changing filters
            this.clearSearch();

            // Apply filter on frontend (no API call needed - DRY!)
            this.applyFilter(filter);
        }

        /**
         * Get conversation ID from URL parameters
         */
        getTargetConversationFromURL() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('conversation_id');
        }

        /**
         * Clear URL parameters without page reload
         */
        clearURLParameters() {
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        /**
         * Auto-select conversation from URL parameter if present
         */
        async autoSelectConversationFromURL() {
            if (!this.targetConversationId) return;

            // Update filter tab UI to show 'all' is active
            this.updateFilterTabUI('all');

            // Find the conversation in the loaded conversations
            const conversation = this.conversations.find(c => c.id == this.targetConversationId);

            if (conversation) {
                console.log('Found target conversation:', conversation);
                // Auto-select the conversation with a slight delay to ensure DOM is ready
                setTimeout(() => {
                    this.selectConversation(this.targetConversationId);
                    this.targetConversationId = null;
                    this.clearURLParameters();
                }, 300);
            } else {
                console.warn('Target conversation not found in loaded conversations');
                // Try to load it directly by ID anyway
                this.selectConversation(this.targetConversationId);
                this.targetConversationId = null;
                this.clearURLParameters();
            }
        }

        /* ---------- Typing (broadcast event version) ---------- */
        handleTyping(typing) {
            if (!this.activeConversation) return;
            if (this.isTyping === typing) return;
            this.isTyping = typing;

            fetch(`/conversations/api/conversation/${this.activeConversation}/typing`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ typing })
            });

            if (typing) {
                clearTimeout(this.typingTimeout);
                this.typingTimeout = setTimeout(() => {
                    this.isTyping = false;
                    fetch(`/conversations/api/conversation/${this.activeConversation}/typing`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ typing: false })
                    });
                }, 1200);
            }
        }

        toggleTyping(e) {
            if (!e.typing) { this.hideTyping(); return; }
            this.showTyping(`${e.user_name} is typing...`);
            clearTimeout(this.typingTimeout);
            this.typingTimeout = setTimeout(() => this.hideTyping(), 1300);
        }

        showTyping(text) {
            let bar = document.getElementById('typingBar');
            if (!bar) {
                bar = document.createElement('div');
                bar.id = 'typingBar';
                bar.className = 'loading';
                bar.style.padding = '8px 16px';
                bar.innerHTML = `<i class="mdi mdi-dots-horizontal"></i> <span id="typingText"></span>`;
                document.getElementById('messagesContainer').appendChild(bar);
            }
            document.getElementById('typingText').textContent = text;
            bar.style.display = 'flex';
            const mc = document.getElementById('messagesContainer');
            mc.scrollTop = mc.scrollHeight;
        }

        hideTyping() {
            const bar = document.getElementById('typingBar');
            if (bar) bar.style.display = 'none';
        }

        // setOnlineStatus(users) {
        //     document.getElementById('contactStatus').textContent = users.length > 1 ? 'Online' : 'Away';
        // }
        // setOnlineStatusAdd(_user) {
        //     document.getElementById('contactStatus').textContent = 'Online';
        // }
        // setOnlineStatusRemove(_user) {
        //     // If only me remains, show Away
        //     // (Echo presence 'here' gives the list initially; for simplicity we show 'Away' on leave)
        //     document.getElementById('contactStatus').textContent = 'Away';
        // }

        /* ---------- Send (kept HTTP, instant UI + real-time to others) ---------- */
        async sendMessage() {
            const input = document.getElementById('messageInput');
            const sendButton = document.getElementById('sendButton');
            const message = input.value.trim();
            if (!message || !this.activeConversation) return;

            sendButton.disabled = true; sendButton.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';

            try {
                const res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ content: message, content_type: 'text' })
                });
                const data = await res.json();
                if (data.success) {
                    input.value = '';
                    input.style.height = 'auto'; // Reset textarea height
                    // Clear draft after sending
                    this.clearDraft(this.activeConversation);
                    // Don't add message to UI immediately - webhook will fire real-time event
                    // Real-time events will handle the message display
                } else {
                    if (data.requires_assignment) {
                        this.showNotification(data.error, 'warning');
                        // Show assign button if not already visible
                        document.getElementById('assignToMeBtn').style.display = 'inline-block';
                        document.getElementById('messageInputArea').style.display = 'none';
                    } else {
                        this.showTemporaryMessage('Failed to send message.', 'error');
                    }
                }
            } catch (e) {
                this.showTemporaryMessage('Error sending message.', 'error');
            } finally {
                sendButton.disabled = false; sendButton.innerHTML = '<i class="fa fa-paper-plane" aria-hidden="true"></i>';
            }
        }


        /* ---------- Small helpers (kept) ---------- */
        
        /**
         * HYBRID SEARCH: Main entry point
         * Tier 1: Instant client-side search (0ms)
         * Tier 2: Deep server-side search (500ms)
         */
        filterConversations(q) {
            // Clear previous timeouts
            clearTimeout(this.searchTimeout);
            clearTimeout(this.deepSearchTimeout);
            
            // Store current query
            this.currentSearchQuery = q;
            
            // If query is empty or too short, reset everything
            if (!q || q.length < 2) {
                this.resetSearch();
                return;
            }
            
            // Tier 1: Immediate client-side search (with small debounce for typing)
            this.searchTimeout = setTimeout(() => {
                this.clientSideSearch(q);
            }, 150); // 150ms debounce for smooth typing
            
            // Tier 2: Deep search after longer delay (only if query >= 2 chars)
            if (q.length >= 2) {
                this.deepSearchTimeout = setTimeout(() => {
                    this.deepSearch(q);
                }, 600); // 600ms delay before hitting server
            }
        }
        
        /**
         * TIER 1: Client-side search (instant)
         * Searches: name, preview, tags, labels, channel, email, phone
         */
        clientSideSearch(query) {
            console.log('🔍 Client-side search:', query);
            
            const q = query.toLowerCase();
            let visibleCount = 0;
            
            document.querySelectorAll('.conversation-item').forEach(item => {
                // Extract all searchable text from DOM
                const name = item.querySelector('.conversation-name')?.textContent.toLowerCase() || '';
                const preview = item.querySelector('.conversation-preview')?.textContent.toLowerCase() || '';
                const channel = item.querySelector('.conversation-channel')?.textContent.toLowerCase() || '';
                
                // Search in tags
                const tags = Array.from(item.querySelectorAll('.conversation-tag-name'))
                    .map(t => t.textContent.toLowerCase()).join(' ');
                
                // Search in labels
                const labels = Array.from(item.querySelectorAll('.label-name'))
                    .map(l => l.textContent.toLowerCase()).join(' ');
                
                // Get conversation ID to search in stored data
                const conversationId = item.getAttribute('data-conversation-id');
                const conversation = this.allConversations.find(c => c.id == conversationId);
                
                // Add email and phone from conversation data
                const email = conversation?.contact?.email?.toLowerCase() || '';
                const phone = conversation?.contact?.phone?.toLowerCase() || '';
                
                // Combine all searchable text
                const searchableText = `${name} ${preview} ${channel} ${tags} ${labels} ${email} ${phone}`;
                
                // Check if matches
                const matches = searchableText.includes(q);
                
                // Show/hide conversation
                item.style.display = matches ? 'flex' : 'none';
                
                // Mark as client-side match
                if (matches) {
                    visibleCount++;
                    item.classList.add('client-match');
                    item.classList.remove('server-match');
                    
                    // Remove deep search indicator if exists
                    const deepIndicator = item.querySelector('.deep-search-indicator');
                    if (deepIndicator) deepIndicator.remove();
                } else {
                    item.classList.remove('client-match');
                }
            });
            
            console.log(`✅ Client search: ${visibleCount} matches`);
            
            // Save to search history
            this.addToSearchHistory(query, visibleCount);
            
            // Rank results by relevance
            this.rankSearchResults(query);
            
            // Show searching indicator
            this.showSearchingIndicator(visibleCount, query);
        }
        
        /**
         * TIER 2: Deep server-side search
         * Searches: ALL messages in conversation history
         */
        async deepSearch(query) {
            if (this.isDeepSearching) {
                console.log('⏳ Deep search already in progress, skipping...');
                return;
            }
            
            // Check if query still matches (user might have changed it)
            if (query !== this.currentSearchQuery) {
                console.log('❌ Query changed, skipping deep search');
                return;
            }
            
            this.isDeepSearching = true;
            console.log('🔍🔍 Deep search starting for:', query);
            
            try {
                const channelId = 0; // Search across all channels
                const url = `/conversations/api/search?q=${encodeURIComponent(query)}&channel_id=${channelId}`;
                
                const response = await fetch(url);
                const data = await response.json();
                
                // Check if query still matches after async operation
                if (query !== this.currentSearchQuery) {
                    console.log('❌ Query changed during search, discarding results');
                    return;
                }
                
                if (data.success) {
                    console.log(`✅ Deep search: ${data.count} conversations with matching messages`);
                    this.displayDeepSearchResults(data.results, query);
                } else {
                    console.error('Deep search failed:', data.message);
                    this.updateSearchSummary(query, 0);
                }
            } catch (error) {
                console.error('❌ Deep search error:', error);
                this.updateSearchSummary(query, 0);
            } finally {
                this.isDeepSearching = false;
            }
        }
        
        /**
         * Display deep search results with relevance scoring
         */
        displayDeepSearchResults(results, query) {
            console.log(`🔍 Displaying ${results.length} deep search results`);
            let newMatches = 0;
            let notFoundInDOM = 0;
            
            results.forEach(result => {
                const conversationItem = document.querySelector(`[data-conversation-id="${result.conversation_id}"]`);
                
                if (conversationItem) {
                    // Check if already visible from client search
                    const wasVisible = conversationItem.style.display === 'flex';
                    
                    // Show conversation if hidden
                    conversationItem.style.display = 'flex';
                    conversationItem.classList.add('server-match');
                    
                    // Store relevance score as data attribute for ranking
                    conversationItem.setAttribute('data-relevance-score', result.relevance_score || 0);
                    
                    if (!wasVisible) {
                        newMatches++;
                    }
                    
                    // Add indicator showing this was found in message history
                    if (!conversationItem.classList.contains('client-match')) {
                        this.addDeepSearchIndicator(conversationItem, result.matched_messages);
                    }
                } else {
                    notFoundInDOM++;
                    console.warn(`⚠️ Conversation ${result.conversation_id} not found in DOM (may be filtered out)`);
                }
            });
            
            if (notFoundInDOM > 0) {
                console.warn(`⚠️ ${notFoundInDOM} conversations found in search but not in current view.`);
                
                // Show info banner about conversations in other channels
                const totalVisible = newMatches;
                const totalFound = results.length;
                
                // Update search summary with helpful message
                const indicator = document.querySelector('.search-status-indicator');
                if (indicator) {
                    indicator.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between p-2 bg-info bg-opacity-10 border-bottom">
                            <span>
                                <i class="mdi mdi-magnify"></i>
                                Found <strong>${totalFound}</strong> conversation${totalFound !== 1 ? 's' : ''} with "${query}"
                            </span>
                            ${notFoundInDOM > 0 ? `
                                <span class="text-muted" style="font-size: 0.85rem;">
                                    (${notFoundInDOM} in other channels - switch to "All" to see them)
                                </span>
                            ` : ''}
                        </div>
                    `;
                }
                return; // Don't call updateSearchSummary below
            }
            
            console.log(`📊 Deep search: ${newMatches} new matches shown, ${notFoundInDOM} not in current filter`);
            
            // Rank and sort all search results by relevance
            this.rankSearchResults(query);
            
            // Update search summary
            this.updateSearchSummary(query, results.length);
        }
        
        /**
         * SMART RANKING: Rank and sort search results by relevance
         * Ranking factors (in order of priority):
         * 1. Exact match in contact name (highest priority)
         * 2. Match in tags/labels
         * 3. Match in email/phone
         * 4. Match in preview/recent messages
         * 5. Server relevance score (from full-text search)
         * 6. Recent activity (tiebreaker)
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
                const conversation = this.allConversations.find(c => c.id == conversationId);
                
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
                
                // 7. CLIENT-SIDE match bonus (15 points)
                if (item.classList.contains('client-match')) {
                    score += 15;
                }
                
                // 8. SERVER relevance score from full-text search (0-10 points)
                const serverRelevance = parseFloat(item.getAttribute('data-relevance-score') || 0);
                score += Math.min(serverRelevance * 2, 10); // Cap at 10 points
                
                // 9. RECENT ACTIVITY bonus (0-5 points based on recency)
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
         * Add deep search indicator badge
         */
        addDeepSearchIndicator(conversationItem, matchedMessages) {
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
            
            // Add tooltip with message snippets
            if (matchedMessages.length > 0) {
                const snippets = matchedMessages.slice(0, 2).map(msg => 
                    `${msg.sender_name}: ${msg.snippet}`
                ).join('\n');
                indicator.title = snippets;
            }
            
            detailsDiv.appendChild(indicator);
        }
        
        /**
         * Show searching indicator at top
         */
        showSearchingIndicator(clientMatches, query) {
            const container = document.getElementById('conversationsContainer');
            if (!container) return;
            
            // Remove existing indicator
            const existing = document.querySelector('.search-status-indicator');
            if (existing) existing.remove();
            
            // Create new indicator
            const indicator = document.createElement('div');
            indicator.className = 'search-status-indicator';
            indicator.innerHTML = `
                <div class="d-flex align-items-center justify-content-between p-2 bg-light border-bottom">
                    <span>
                        <i class="mdi mdi-magnify"></i>
                        <strong>${clientMatches}</strong> quick result${clientMatches !== 1 ? 's' : ''}
                    </span>
                    <span class="text-muted">
                        <i class="mdi mdi-loading mdi-spin"></i>
                        Searching messages...
                    </span>
                </div>
            `;
            
            container.insertBefore(indicator, container.firstChild);
        }
        
        /**
         * Update search summary with final results
         */
        updateSearchSummary(query, deepMatches) {
            const indicator = document.querySelector('.search-status-indicator');
            if (!indicator) return;
            
            const clientMatches = document.querySelectorAll('.conversation-item.client-match:not([style*="none"])').length;
            const serverOnlyMatches = document.querySelectorAll('.conversation-item.server-match:not(.client-match):not([style*="none"])').length;
            const totalMatches = document.querySelectorAll('.conversation-item[style*="flex"]').length;
            
            indicator.innerHTML = `
                <div class="d-flex align-items-center justify-content-between p-2 bg-light border-bottom">
                    <span>
                        <i class="mdi mdi-magnify"></i>
                        <strong>${totalMatches}</strong> result${totalMatches !== 1 ? 's' : ''} for "${query}"
                    </span>
                    <span class="text-muted" style="font-size: 0.85rem;">
                        ${clientMatches} in names/tags${serverOnlyMatches > 0 ? `, ${serverOnlyMatches} in messages` : ''}
                    </span>
                </div>
            `;
        }
        
        /**
         * Reset search to show all conversations
         */
        resetSearch() {
            console.log('🔄 Resetting search');
            
            // Show all conversations
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.style.display = 'flex';
                item.classList.remove('client-match', 'server-match');
            });
            
            // Remove indicators
            this.hideSearchResults();
            
            // Clear query
            this.currentSearchQuery = '';
        }
        
        /**
         * Hide all search-related UI elements
         */
        hideSearchResults() {
            const indicator = document.querySelector('.search-status-indicator');
            if (indicator) indicator.remove();
            
            document.querySelectorAll('.deep-search-indicator').forEach(el => el.remove());
        }
        
        /**
         * Clear search completely (input + results + query)
         * Called when changing channels or filters
         */
        clearSearch() {
            console.log('🧹 Clearing search completely');
            
            // Clear search input field
            const searchInput = document.getElementById('searchConversations');
            if (searchInput) {
                searchInput.value = '';
            }
            
            // Reset search state
            this.currentSearchQuery = '';
            
            // Clear all timeouts
            clearTimeout(this.searchTimeout);
            clearTimeout(this.deepSearchTimeout);
            
            // Reset search flag
            this.isDeepSearching = false;
            
            // Show all conversations (remove any search filtering)
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.style.display = 'flex';
                item.classList.remove('client-match', 'server-match');
            });
            
            // Remove all search indicators
            this.hideSearchResults();
        }

        getInitials(name) {
            if (!name) return 'U';
            const parts = name.trim().split(/\s+/);
            return (parts[0][0] || 'U') + (parts[1]?.[0] || '');
        }

        formatTime(ts) {
            if (!ts) return '';
            const d = new Date(ts);

            // Convert to IST (Asia/Kolkata) and format as 12-hour time
            return d.toLocaleTimeString('en-US', {
                timeZone: 'Asia/Kolkata',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
        }

        getMessageStatusIcon(status) {
            if (!status) return '';

            const statusIcons = {
                'sent': '<i class="mdi mdi-check message-status-icon" title="Sent"></i>',
                'delivered': '<i class="mdi mdi-check-all message-status-icon" title="Delivered"></i>',
                'read': '<i class="mdi mdi-check-all message-status-icon message-status-read" title="Read"></i>',
                'failed': '<i class="mdi mdi-close-circle message-status-icon message-status-failed" title="Failed"></i>',
                'pending': '<i class="mdi mdi-clock-outline message-status-icon message-status-pending" title="Pending"></i>'
            };

            return statusIcons[status.toLowerCase()] || '';
        }

        addMessageToUI(message) {
            if (!this.activeConversation || this.activeConversation != message.conversation_id) return;
            const container = document.getElementById('messagesContainer');

            // Debug: Log the message to see if status is present
            console.log('addMessageToUI - message:', message);
            console.log('addMessageToUI - status:', message.status);

            // Check if we need a date separator for this new message
            const messageDate = new Date(message.created_at);
            const istDate = new Date(messageDate.toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
            const dateString = istDate.toDateString();

            // Get all date separators and find the last one
            const allSeparators = container.querySelectorAll('.date-separator');
            const lastSeparator = allSeparators.length > 0 ? allSeparators[allSeparators.length - 1] : null;
            const lastDateText = lastSeparator ? lastSeparator.querySelector('.date-separator-text').textContent.trim() : null;

            // Check if we need a new date separator
            const today = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
            const yesterday = new Date(today);
            yesterday.setDate(yesterday.getDate() - 1);

            let dateDisplay;
            if (dateString === today.toDateString()) {
                dateDisplay = 'Today';
            } else if (dateString === yesterday.toDateString()) {
                dateDisplay = 'Yesterday';
            } else {
                dateDisplay = istDate.toLocaleDateString('en-GB', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
            }

            let html = '';

            // Add date separator ONLY if the date is different from the last separator
            // This prevents duplicate "Today" separators
            if (lastDateText !== dateDisplay) {
                html += `
                    <div class="date-separator">
                        <div class="date-separator-line"></div>
                        <span class="date-separator-text">${dateDisplay}</span>
                        <div class="date-separator-line"></div>
                    </div>
                `;
            }

            // Add message
            // Use status or default to 'sent' for outgoing messages
            const messageStatus = message.status || (message.message_type === 'outgoing' ? 'sent' : null);

            html += `
                <div class="message-item ${message.message_type}">
                    <div class="message-avatar">${this.getInitials(message.sender.name)}</div>
                    <div class="message-content">
                        <div class="message-bubble">
                            <div class="message-text">${message.content}</div>
                            <div class="message-time">
                                ${this.formatTime(message.created_at)}
                                ${message.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus) : ''}
                            </div>
                        </div>
                    </div>
                </div>`;

            container.insertAdjacentHTML('beforeend', html);
            container.scrollTop = container.scrollHeight;
        }

        async assignConversationToMe() {
            if (!this.activeConversation) return;

            try {
                const response = await fetch(`/conversations/api/conversation/${this.activeConversation}/assign-to-me`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                const data = await response.json();
                if (data.success) {
                    // Show success message
                    this.showNotification('Conversation assigned to you successfully!', 'success');

                    // Update conversation in allConversations array FIRST
                    const conv = this.allConversations.find(c => c.id == this.activeConversation);
                    if (conv && data.conversation) {
                        conv.assigned_agent_id = data.conversation.assigned_agent_id;
                        conv.assigned_agent_name = data.conversation.assigned_agent_name;
                        conv.assigned_agent_email = data.conversation.assigned_agent_email;

                        console.log('Assigned conversation to me:', {
                            conversationId: conv.id,
                            assignedTo: conv.assigned_agent_name,
                            agentId: conv.assigned_agent_id
                        });
                    }

                    // Re-apply current filter to immediately update the view (DRY - no API call)
                    this.applyFilter(this.currentFilter);

                    // Refresh assignment status for message input
                    await this.checkAssignmentStatus(this.activeConversation);
                } else {
                    this.showNotification('Failed to assign conversation: ' + data.error, 'error');
                }
            } catch (error) {
                console.error('Error assigning conversation:', error);
                this.showNotification('Error assigning conversation', 'error');
            }
        }

        async generateAiSummary() {
            if (!this.activeConversation) return;

            try {
                const response = await fetch(`/conversations/${this.activeConversation}/ai-summary`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });

                const data = await response.json();
                if (data.success) {
                    document.getElementById('aiSummaryContent').innerHTML = data.summary;
                } else {
                    setTimeout(() => {
                        $('#aiSummaryModal').modal('hide');
                    }, 1000);
                    setTimeout(() => {
                        this.showNotification('Failed to generate AI summary: ' + data.error, 'error');
                    }, 2000);
                }
            } catch (error) {
                console.error('Error generating AI summary:', error);
                this.showNotification('Error generating AI summary', 'error');
            }
        }

        showNotification(message, type = 'info') {
            // Simple notification system
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(notification);

            // Auto remove after 5 seconds
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        updateConversationInList(conversationData) {
            const conversationId = conversationData.id;

            // Update in allConversations array first
            const convIndex = this.allConversations.findIndex(c => c.id == conversationId);
            if (convIndex !== -1) {
                const conv = this.allConversations[convIndex];
                
                // Update existing conversation
                if (conversationData.last_activity) conv.last_activity = conversationData.last_activity;
                if (conversationData.last_message_at) conv.last_message_at = conversationData.last_message_at;
                if (conversationData.last_message_type) conv.last_message_type = conversationData.last_message_type;
                if (conversationData.preview) conv.preview = conversationData.preview;
                if (typeof conversationData.unread_count !== 'undefined') conv.unread_count = conversationData.unread_count;
                if (conversationData.assigned_agent_id) conv.assigned_agent_id = conversationData.assigned_agent_id;
                if (conversationData.assigned_agent_name) conv.assigned_agent_name = conversationData.assigned_agent_name;
                if (conversationData.priority) conv.priority = conversationData.priority;
                if (conversationData.tags) conv.tags = conversationData.tags;
                
                // Move conversation to top of allConversations array (most recent first)
                if (convIndex !== 0) {
                    this.allConversations.splice(convIndex, 1); // Remove from current position
                    this.allConversations.unshift(conv); // Add to beginning
                    console.log('📌 Moved conversation to top:', conversationId);
                }
                
                // Re-apply current filter to update the view
                // Note: applyFilter -> renderConversations will automatically call reapplySearchFilter if search is active
                this.applyFilter(this.currentFilter);
            } else {
                // New conversation detected - reload the conversation list
                console.log('New conversation detected, reloading conversation list:', conversationId);
                this.loadChannels().then(() => {
                    // After reloading, apply the current filter
                    // Note: applyFilter -> renderConversations will automatically call reapplySearchFilter if search is active
                    this.applyFilter(this.currentFilter);
                    // Show notification
                    this.showNotification('New conversation received', 'info');
                });
            }
        }

        updateConversationListMeta(conversationId, payload) {
            if (!payload) return;

            // Update in allConversations array first
            const convIndex = this.allConversations.findIndex(c => c.id == conversationId);
            if (convIndex !== -1) {
                const conv = this.allConversations[convIndex];
                
                if (payload.last_activity) conv.last_activity = payload.last_activity;
                if (payload.last_message_at) conv.last_message_at = payload.last_message_at;
                if (payload.last_message_type) conv.last_message_type = payload.last_message_type;
                if (payload.preview) conv.preview = payload.preview;
                if (typeof payload.unread_count !== 'undefined') conv.unread_count = payload.unread_count;
                
                // Move conversation to top of allConversations array (most recent first)
                if (convIndex !== 0) {
                    this.allConversations.splice(convIndex, 1); // Remove from current position
                    this.allConversations.unshift(conv); // Add to beginning
                    console.log('📌 Moved conversation to top:', conversationId);
                }
            }

            // Re-apply current filter to update the view (DRY - maintains filter consistency)
            // Note: applyFilter -> renderConversations will automatically call reapplySearchFilter if search is active
            this.applyFilter(this.currentFilter);
        }

        async markConversationAsRead(conversationId) {
            try {
                const res = await fetch(`/conversations/api/conversation/${conversationId}/mark-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await res.json();
                if (data.success) {
                    // Update in allConversations array
                    const conv = this.allConversations.find(c => c.id == conversationId);
                    if (conv) conv.unread_count = 0;

                    // Re-apply current filter to update the view (DRY - maintains filter consistency)
                    // Note: applyFilter -> renderConversations will automatically call reapplySearchFilter if search is active
                    this.applyFilter(this.currentFilter);
                }
            } catch (e) { /* non-blocking */ }
        }

        showTemporaryMessage(message, type = 'success') {
            const existing = document.querySelector('.temporary-message'); if (existing) existing.remove();
            const el = document.createElement('div');
            el.className = `temporary-message alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
            el.style.cssText = `position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;`;
            el.innerHTML = `<i class="mdi mdi-${type === 'success' ? 'check-circle' : 'alert-circle'} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
            document.body.appendChild(el);
            setTimeout(() => el.remove(), 3000);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.conversationChat = new ConversationChat();
    });

    // Global variables for assignment
    let currentConversationIdForAssignment = null;
    let selectedAgentId = null;
    let agentsList = [];

    function emptyMessageInput() {
        document.getElementById('messageInput').value = '';
    }

    // Toggle conversation menu dropdown
    function toggleConversationMenu(conversationId) {
        const menu = document.getElementById(`menu-${conversationId}`);
        const allMenus = document.querySelectorAll('.conversation-menu-dropdown');

        // Close all other menus
        allMenus.forEach(m => {
            if (m.id !== `menu-${conversationId}`) {
                m.classList.remove('show');
            }
        });

        // Toggle current menu
        menu.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.conversation-menu')) {
            document.querySelectorAll('.conversation-menu-dropdown').forEach(m => {
                m.classList.remove('show');
            });
        }
    });

    // Open assign agent modal
    async function openAssignAgentModal(conversationId) {
        currentConversationIdForAssignment = conversationId;
        selectedAgentId = null;

        // Show modal
        document.getElementById('assignAgentModal').classList.add('show');

        // Load agents list
        await loadAgentsList();

        // Close the conversation menu
        document.querySelectorAll('.conversation-menu-dropdown').forEach(m => {
            m.classList.remove('show');
        });
    }

    // Close assign agent modal
    function closeAssignAgentModal() {
        document.getElementById('assignAgentModal').classList.remove('show');
        currentConversationIdForAssignment = null;
        selectedAgentId = null;
    }

    // Load agents list
    async function loadAgentsList() {
        const agentsListContainer = document.getElementById('agentsList');
        agentsListContainer.innerHTML = '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading agents...</div>';

        try {
            const response = await fetch('/conversations/api/agents', {
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });
            const data = await response.json();

            if (data.success) {
                const agents = data.agents;
                const userRole = data.user_role;

                if (agents.length === 0) {
                    agentsListContainer.innerHTML = '<div class="text-center text-muted">No agents available</div>';
                    return;
                }

                let html = '';

                // Super admin sees hierarchical structure (admins and their agents)
                if (userRole === 'super_admin') {
                    agents.forEach(admin => {
                        // Admin header (clickable)
                        html += `
                            <div class="agent-item" data-agent-id="${admin.id}" onclick="selectAgent(${admin.id})">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="mdi mdi-shield-account" style="font-size: 24px; color: #007bff;"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">${admin.name}</div>
                                        <small class="text-muted">${admin.email}</small>
                                        <small class="badge bg-primary ms-2">${admin.role}</small>
                                    </div>
                                </div>
                            </div>
                        `;

                        // Admin's agents (indented)
                        if (admin.agents && admin.agents.length > 0) {
                            admin.agents.forEach(agent => {
                                html += `
                                    <div class="agent-item" data-agent-id="${agent.id}" onclick="selectAgent(${agent.id})" style="padding-left: 40px; background-color: #f8f9fa;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="mdi mdi-account" style="font-size: 20px; color: #6c757d;"></i>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold">${agent.name}</div>
                                                <small class="text-muted">${agent.email}</small>
                                                <small class="badge bg-info ms-2">${agent.role}</small>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                        }
                    });
                } else {
                    // Admin sees flat list of their agents
                    html = agents.map(agent => `
                        <div class="agent-item" data-agent-id="${agent.id}" onclick="selectAgent(${agent.id})">
                            <div class="d-flex align-items-center gap-2">
                                <i class="mdi mdi-account-circle" style="font-size: 24px;"></i>
                                <div>
                                    <div class="fw-bold">${agent.name}</div>
                                    <small class="text-muted">${agent.email}</small>
                                    <small class="badge bg-info ms-2">${agent.role}</small>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }

                agentsListContainer.innerHTML = html;
            } else {
                agentsListContainer.innerHTML = '<div class="text-center text-danger">Failed to load agents</div>';
            }
        } catch (error) {
            console.error('Error loading agents:', error);
            agentsListContainer.innerHTML = '<div class="text-center text-danger">Error loading agents</div>';
        }
    }

    // Select agent
    function selectAgent(agentId) {
        selectedAgentId = agentId;

        // Update UI
        document.querySelectorAll('.agent-item').forEach(item => {
            item.classList.remove('selected');
        });
        document.querySelector(`[data-agent-id="${agentId}"]`)?.classList.add('selected');

        // Enable assign button
        document.getElementById('confirmAssignBtn').disabled = false;
    }

    // Confirm agent assignment
    async function confirmAssignAgent() {
        if (!selectedAgentId || !currentConversationIdForAssignment) {
            alert('Please select an agent');
            return;
        }

        const confirmBtn = document.getElementById('confirmAssignBtn');
        const originalText = confirmBtn.innerHTML;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Assigning...';

        try {
            const response = await fetch(`/conversations/api/conversation/${currentConversationIdForAssignment}/assign-to-agent`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ agent_id: selectedAgentId })
            });

            const data = await response.json();

            if (data.success) {
                // Show success message
                if (window.conversationChat) {
                    window.conversationChat.showNotification('Conversation assigned successfully!', 'success');

                    // Update conversation in allConversations array (DRY - no API call)
                    const conv = window.conversationChat.allConversations.find(c => c.id == currentConversationIdForAssignment);
                    if (conv && data.conversation) {
                        // Update the conversation with new assignment data
                        conv.assigned_agent_id = data.conversation.assigned_agent_id;
                        conv.assigned_agent_name = data.conversation.assigned_agent_name;
                        conv.assigned_agent_email = data.conversation.assigned_agent_email;

                        console.log('Updated conversation assignment:', {
                            conversationId: conv.id,
                            assignedTo: conv.assigned_agent_name,
                            agentId: conv.assigned_agent_id
                        });
                    }

                    // Re-apply current filter to immediately update the view (DRY - no API call)
                    window.conversationChat.applyFilter(window.conversationChat.currentFilter);

                    // If this is the active conversation, refresh assignment status
                    if (window.conversationChat.activeConversation == currentConversationIdForAssignment) {
                        await window.conversationChat.checkAssignmentStatus(currentConversationIdForAssignment);
                    }
                }

                // Close modal
                closeAssignAgentModal();
            } else {
                alert('Failed to assign conversation: ' + data.error);
            }
        } catch (error) {
            console.error('Error assigning conversation:', error);
            alert('Error assigning conversation');
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = originalText;
        }
    }

    // Close modal when clicking outside
    document.addEventListener('click', (e) => {
        const modal = document.getElementById('assignAgentModal');
        if (e.target === modal) {
            closeAssignAgentModal();
        }
    });

    // Sync Channels and Conversations function
    function syncChannelsAndConversations() {
        const btn = event.target;
        const originalText = btn.innerHTML;

        btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Syncing...';
        btn.disabled = true;

        fetch('{{ route("conversations.sync") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            if (data.message) {
                alert(`Sync completed!\nImported: ${data.imported}\nUpdated: ${data.updated}\nTotal: ${data.total}`);
                // Reload the page to show the new channels and conversations
                setTimeout(() => window.location.reload(), 2000);
            } else {
                alert('Sync failed: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Sync error:', error);
            alert('Sync failed. Check console for details.');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    // Sync Conversations function (for sidebar button)
    function syncConversations() {

        // show confirmation dialog
        if (!confirm('Are you sure you want to sync conversations?')) {
            return;
        }

        // show temporary message
        window.conversationChat.showTemporaryMessage('Syncing conversations...', 'success');

        // show loading spinner
        const syncConversationsBtn = $('#syncConversationsBtn');
        syncConversationsBtn.html('<i class="mdi mdi-loading mdi-spin"></i> Syncing...');
        syncConversationsBtn.addClass('disabled');
        syncConversationsBtn.css('pointer-events', 'none');

        fetch('{{ route("conversations.sync") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            if (data.message) {
                // Show success message
                const chatApp = window.conversationChat;
                if (chatApp) {
                    chatApp.showTemporaryMessage(`Sync completed!`, 'success');
                    // Refresh channels and conversations
                    // chatApp.loadChannels();
                } else {
                    alert(`Sync completed!`);
                    window.location.reload();
                }
            } else {
                alert('Sync failed: Network error please try after some time');
                console.log(data.error);

            }
        })
        .catch(error => {
            console.error('Sync error:', error);
            alert('Sync failed: Network error please try after some time');
        })
        .finally(() => {
            setTimeout(() => {
                console.log('setTimeout');
                window.location.reload();
            }, 2000);
        });
    }

    $(document).ready(function () {

        // add class in body
        $('body').addClass('sidebar-icon-only');

  if ($(window).width() < 768) {
    // 768 se chhoti screen
    $(".chat-messages-area").hide();
  }else{
                $(".welcome-container").show();
  }

   $('.back-icon').on('click', function() {
             if ($(window).width() < 768) {
                   // 768 se chhoti screen
                $(".conversations-sidebar").show();
                $(".chat-messages-area").hide();
                 }else{
                    $('#conversationsList').show();
                    $('.chat-messages-area').hide();
                    $('.welcome-container').show();
                 }
        });
});

// ============================================
// TAG MANAGEMENT FUNCTIONS
// ============================================

let selectedConversationIdForTags = null;
let selectedTagIds = [];
let allAvailableTags = [];
let currentConversationTags = [];

// Open Assign Tags Modal
function openAssignTagsModal(conversationId) {
    selectedConversationIdForTags = conversationId;
    selectedTagIds = [];

    const modal = document.getElementById('assignTagsModal');
    modal.classList.add('show');

    // Load tags first to determine if we should show "Assign" or "Change"
    loadCurrentTags(conversationId).then(() => {
        // Update modal title and button based on whether a tag exists
        const hasTag = currentConversationTags.length > 0;
        const modalTitle = document.getElementById('modalTitle');
        const confirmBtn = document.getElementById('confirmAssignTagsBtn');

        if (hasTag) {
            modalTitle.textContent = 'Change Tag';
            confirmBtn.textContent = 'Change Tag';
        } else {
            modalTitle.textContent = 'Assign Tag';
            confirmBtn.textContent = 'Assign Tag';
        }
    });

    loadAvailableTags();
}

// Close Assign Tags Modal
function closeAssignTagsModal() {
    const modal = document.getElementById('assignTagsModal');
    modal.classList.remove('show');
    selectedConversationIdForTags = null;
    selectedTagIds = [];
}

// Load available tags
async function loadAvailableTags() {
    const container = document.getElementById('tagsList');
    container.innerHTML = '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading tags...</div>';

    try {
        const response = await fetch('/conversations/api/tags');
        const data = await response.json();

        if (data.success) {
            allAvailableTags = data.tags;
            displayAvailableTags(data.tags);
        } else {
            container.innerHTML = '<div class="text-danger small">Failed to load tags</div>';
        }
    } catch (error) {
        console.error('Error loading tags:', error);
        container.innerHTML = '<div class="text-danger small">Error loading tags</div>';
    }
}

// Display available tags (only one can be selected at a time)
function displayAvailableTags(tags) {
    const container = document.getElementById('tagsList');

    if (tags.length === 0) {
        container.innerHTML = '<div class="text-muted small">No tags available. <a href="/crm/tags/create">Create one</a></div>';
        return;
    }

    container.innerHTML = tags.map(tag => {
        const isCurrentTag = currentConversationTags.some(ct => ct.id === tag.id);
        const isSelected = selectedTagIds.includes(tag.id);
        const selectedClass = isSelected ? 'selected' : '';
        const currentTagClass = isCurrentTag ? 'opacity-75' : '';
        const currentTagBadge = isCurrentTag ? '<span class="badge bg-success ms-2" style="font-size: 9px;">Current</span>' : '';

        return `
            <div class="tag-item ${selectedClass} ${currentTagClass}"
                 style="background-color: ${tag.color}; ${isCurrentTag ? 'border: 2px solid #28a745;' : ''}"
                 onclick="toggleTagSelection(${tag.id})"
                 title="${tag.description || tag.name}">
                <i class="mdi mdi-tag"></i>
                <span>${tag.name}${currentTagBadge}</span>
                ${isSelected ? '<i class="mdi mdi-check-circle"></i>' : ''}
            </div>
        `;
    }).join('');
}

// Load current tags for conversation
async function loadCurrentTags(conversationId) {
    const container = document.getElementById('currentTagsContainer');
    container.innerHTML = '<div class="text-center text-muted small"><i class="mdi mdi-loading mdi-spin"></i> Loading...</div>';

    try {
        const response = await fetch(`/conversations/api/conversation/${conversationId}/tags`);
        const data = await response.json();

        if (data.success) {
            currentConversationTags = data.tags;
            displayCurrentTags(data.tags);
        } else {
            container.innerHTML = '<div class="text-muted small">No tags assigned</div>';
        }
    } catch (error) {
        console.error('Error loading current tags:', error);
        container.innerHTML = '<div class="text-danger small">Error loading tags</div>';
    }
}

// Display current tags (only one tag allowed)
function displayCurrentTags(tags) {
    const container = document.getElementById('currentTagsContainer');

    if (tags.length === 0) {
        container.innerHTML = '<div class="text-muted small">No tag assigned to this conversation</div>';
        return;
    }

    // Show only the first tag (since only one is allowed)
    const tag = tags[0];
    container.innerHTML = `
        <div class="current-tag-badge" style="background-color: ${tag.color};">
            <i class="mdi mdi-tag"></i>
            <span>${tag.name}</span>
            <i class="mdi mdi-close-circle remove-tag" onclick="removeTagFromConversation(${tag.id})" title="Remove tag"></i>
        </div>
    `;
}

// Toggle tag selection (Only one tag can be selected at a time)
function toggleTagSelection(tagId) {
    // If clicking the already selected tag, deselect it
    if (selectedTagIds.includes(tagId)) {
        selectedTagIds = [];
    } else {
        // Replace any existing selection with the new tag
        selectedTagIds = [tagId];
    }

    // Re-render tags
    displayAvailableTags(allAvailableTags);
}

// Confirm assign tags
async function confirmAssignTags() {
    if (selectedTagIds.length === 0) {
        showNotification('Please select a tag', 'error');
        return;
    }

    const confirmBtn = document.getElementById('confirmAssignTagsBtn');
    const hasExistingTag = currentConversationTags.length > 0;
    const actionText = hasExistingTag ? 'Changing' : 'Assigning';

    confirmBtn.disabled = true;
    confirmBtn.innerHTML = `<i class="mdi mdi-loading mdi-spin"></i> ${actionText}...`;

    try {
        const response = await fetch(`/conversations/api/conversation/${selectedConversationIdForTags}/assign-tags`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                tag_ids: selectedTagIds
            })
        });

        const data = await response.json();

        if (data.success) {
            // Show success message
            const message = hasExistingTag ? 'Tag changed successfully' : 'Tag assigned successfully';
            showNotification(message, 'success');

            // Reload current tags
            await loadCurrentTags(selectedConversationIdForTags);

            // Clear selection
            selectedTagIds = [];
            displayAvailableTags(allAvailableTags);

            // Update conversation in allConversations array (DRY - no API call)
            if (window.conversationChat && data.tags) {
                const conv = window.conversationChat.allConversations.find(c => c.id == selectedConversationIdForTags);
                if (conv) {
                    conv.tags = data.tags;
                }

                // Re-apply current filter (DRY - no API call)
                window.conversationChat.applyFilter(window.conversationChat.currentFilter);
            }
        } else {
            showNotification(data.error || 'Failed to assign tag', 'error');
        }
    } catch (error) {
        console.error('Error assigning tag:', error);
        showNotification('Error assigning tag', 'error');
    } finally {
        confirmBtn.disabled = false;
        const buttonText = hasExistingTag ? 'Change Tag' : 'Assign Tag';
        confirmBtn.innerHTML = buttonText;
    }
}

// Remove tag from conversation
async function removeTagFromConversation(tagId) {
    if (!confirm('Remove this tag from the conversation?')) {
        return;
    }

    try {
        const response = await fetch(`/conversations/api/conversation/${selectedConversationIdForTags}/tag/${tagId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });

        const data = await response.json();

        if (data.success) {
            showNotification('Tag removed successfully', 'success');
            // Reload current tags
            await loadCurrentTags(selectedConversationIdForTags);
            // Reload available tags
            displayAvailableTags(allAvailableTags);

            // Update conversation in allConversations array (DRY - no API call)
            if (window.conversationChat) {
                const conv = window.conversationChat.allConversations.find(c => c.id == selectedConversationIdForTags);
                if (conv) {
                    conv.tags = conv.tags.filter(t => t.id != tagId);
                }

                // Re-apply current filter (DRY - no API call)
                window.conversationChat.applyFilter(window.conversationChat.currentFilter);
            }
        } else {
            showNotification(data.error || 'Failed to remove tag', 'error');
        }
    } catch (error) {
        console.error('Error removing tag:', error);
        showNotification('Error removing tag', 'error');
    }
}

// ============================================
// LABEL MANAGEMENT FUNCTIONS
// ============================================

// Label Management Variables
let currentConversationLabels = [];
let selectedLabelIds = [];
let allAvailableLabels = [];
let selectedConversationIdForLabels = null;

// Open Assign Labels Modal
async function openAssignLabelsModal(conversationId) {
    selectedConversationIdForLabels = conversationId;
    selectedLabelIds = [];

    const modal = document.getElementById('assignLabelsModal');
    modal.classList.add('show');

    // Load available labels and current labels
    await Promise.all([
        loadAvailableLabels(),
        loadCurrentLabels(conversationId)
    ]);
}

// Close Assign Labels Modal
function closeAssignLabelsModal() {
    const modal = document.getElementById('assignLabelsModal');
    modal.classList.remove('show');
    selectedConversationIdForLabels = null;
    selectedLabelIds = [];
}

// Load available labels from API
async function loadAvailableLabels() {
    const container = document.getElementById('labelsListContainer');
    try {
        const response = await fetch('/crm/labels/api/for-conversation');

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();
        console.log('Labels API response:', data); // Debug log

        if (data.success && data.available_labels) {
            allAvailableLabels = data.available_labels;
            displayAvailableLabels(data.available_labels);
        } else {
            console.error('Invalid response structure:', data);
            container.innerHTML = '<div class="text-danger small">Invalid response from server</div>';
        }
    } catch (error) {
        console.error('Error loading labels:', error);
        container.innerHTML = '<div class="text-danger small">Error loading labels. Check console for details.</div>';
    }
}

// Display available labels
function displayAvailableLabels(labels) {
    const container = document.getElementById('labelsListContainer');

    if (labels.length === 0) {
        container.innerHTML = '<div class="text-muted small">No labels available. <a href="/crm/labels/create">Create one</a></div>';
        return;
    }

    container.innerHTML = labels.map(label => {
        const isCurrentLabel = currentConversationLabels.some(cl => cl.id === label.id);
        const isSelected = selectedLabelIds.includes(label.id);
        const selectedClass = isSelected ? 'selected' : '';
        const currentLabelClass = isCurrentLabel ? 'opacity-75' : '';
        const currentLabelBadge = isCurrentLabel ? '<span class="badge bg-success ms-1" style="font-size: 9px;">Current</span>' : '';
        const typeIcon = label.is_global ? '<i class="mdi mdi-earth" title="Global"></i>' : '<i class="mdi mdi-account" title="Individual"></i>';

        return `
            <div class="label-item ${selectedClass} ${currentLabelClass}"
                 style="background-color: ${label.color}; ${isCurrentLabel ? 'border: 2px solid #28a745;' : ''}"
                 onclick="toggleLabelSelection(${label.id})"
                 title="${label.name} - ${label.is_global ? 'Global' : 'Individual'} Label">
                <i class="mdi mdi-label"></i>
                <span>${label.name}${currentLabelBadge}</span>
                ${typeIcon}
                ${isSelected ? '<i class="mdi mdi-check-circle"></i>' : ''}
            </div>
        `;
    }).join('');
}

// Load current labels for conversation
async function loadCurrentLabels(conversationId) {
    const container = document.getElementById('currentLabelsContainer');
    container.innerHTML = '<div class="text-center text-muted small"><i class="mdi mdi-loading mdi-spin"></i> Loading...</div>';

    try {
        const response = await fetch(`/conversations/api/conversation/${conversationId}/labels`);
        const data = await response.json();

        if (data.success) {
            currentConversationLabels = data.labels;
            displayCurrentLabels(data.labels);
        } else {
            container.innerHTML = '<div class="text-muted small">No labels assigned</div>';
        }
    } catch (error) {
        console.error('Error loading current labels:', error);
        container.innerHTML = '<div class="text-danger small">Error loading labels</div>';
    }
}

// Display current labels
function displayCurrentLabels(labels) {
    const container = document.getElementById('currentLabelsContainer');

    if (labels.length === 0) {
        container.innerHTML = '<div class="text-muted small">No labels assigned to this conversation</div>';
        return;
    }

    container.innerHTML = labels.map(label => `
        <div class="current-label-badge" style="background-color: ${label.color};">
            <i class="mdi mdi-label"></i>
            <span>${label.name}</span>
            <i class="mdi mdi-close-circle remove-label" onclick="removeLabelFromConversation(${label.id})" title="Remove label"></i>
        </div>
    `).join('');
}

// Toggle label selection
function toggleLabelSelection(labelId) {
    if (selectedLabelIds.includes(labelId)) {
        selectedLabelIds = selectedLabelIds.filter(id => id !== labelId);
    } else {
        selectedLabelIds.push(labelId);
    }

    displayAvailableLabels(allAvailableLabels);
}

// Confirm assign labels
async function confirmAssignLabels() {
    if (selectedLabelIds.length === 0) {
        showNotification('Please select at least one label', 'error');
        return;
    }

    const confirmBtn = document.getElementById('confirmAssignLabelsBtn');
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Assigning...';

    try {
        let successCount = 0;
        for (const labelId of selectedLabelIds) {
            const response = await fetch('/crm/labels/api/assign', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    conversation_id: selectedConversationIdForLabels,
                    label_id: labelId
                })
            });

            const data = await response.json();
            if (data.success) {
                successCount++;
            }
        }

        if (successCount > 0) {
            showNotification(`${successCount} label(s) assigned successfully!`, 'success');

            // Reload current labels in modal
            await loadCurrentLabels(selectedConversationIdForLabels);

            // Clear selection
            selectedLabelIds = [];
            displayAvailableLabels(allAvailableLabels);

            // Fetch updated conversation data and update in place
            console.log('🔄 Updating conversation labels...');
            console.log('🔍 Conversation ID:', selectedConversationIdForLabels);
            console.log('🔍 conversationChat exists?', !!window.conversationChat);
            console.log('🔍 selectedChannelId:', window.conversationChat?.selectedChannelId);
            console.log('🔍 currentChannel:', window.conversationChat?.currentChannel);

            if (window.conversationChat) {
                const channelId = window.conversationChat.selectedChannelId ?? window.conversationChat.currentChannel;
                console.log('🔍 Using channel ID:', channelId);

                if (channelId !== null && channelId !== undefined) {
                try {
                    // Fetch just this conversation's updated data
                    const url = `/conversations/api/conversation/${selectedConversationIdForLabels}/labels`;
                    console.log('📡 Fetching from:', url);
                    const response = await fetch(url);
                    console.log('📡 Response status:', response.status);
                    const data = await response.json();
                    console.log('📡 Response data:', data);

                    if (data.success && data.labels) {
                        console.log('📡 Fetched updated labels:', data.labels);

                        // Update in allConversations
                        const convIndex = window.conversationChat.allConversations.findIndex(c => c.id == selectedConversationIdForLabels);
                        if (convIndex !== -1) {
                            window.conversationChat.allConversations[convIndex].labels = data.labels;
                            console.log('✅ Updated allConversations');
                        }

                        // Update in filtered conversations
                        const filteredIndex = window.conversationChat.conversations.findIndex(c => c.id == selectedConversationIdForLabels);
                        if (filteredIndex !== -1) {
                            window.conversationChat.conversations[filteredIndex].labels = data.labels;
                            console.log('✅ Updated filtered conversations');
                        }

                        // Re-render the conversation list
                        window.conversationChat.renderConversations();
                        console.log('✅ Labels updated successfully!');
                    } else {
                        console.warn('⚠️ Condition failed:', {
                            'data.success': data.success,
                            'data.labels exists': !!data.labels,
                            'data.labels length': data.labels?.length
                        });
                    }
                } catch (error) {
                    console.error('❌ Error fetching updated labels:', error);
                    // Fallback: reload entire conversation list
                    console.log('🔄 Falling back to full reload...');
                    await window.conversationChat.loadConversations(channelId);
                }
                } else {
                    console.warn('⚠️ No channel ID available!');
                }
            } else {
                console.warn('⚠️ conversationChat not found!');
            }
        } else {
            showNotification('Failed to assign labels', 'error');
        }
    } catch (error) {
        console.error('Error assigning labels:', error);
        showNotification('Error assigning labels', 'error');
    } finally {
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = 'Assign Selected';
    }
}

// Remove label from conversation
async function removeLabelFromConversation(labelId) {
    if (!confirm('Remove this label from the conversation?')) {
        return;
    }

    try {
        const response = await fetch('/crm/labels/api/remove', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                conversation_id: selectedConversationIdForLabels,
                label_id: labelId
            })
        });

        const data = await response.json();

        if (data.success) {
            showNotification('Label removed successfully', 'success');
            await loadCurrentLabels(selectedConversationIdForLabels);
            await loadAvailableLabels();

            // Reload conversation list to show updated labels
            if (window.conversationChat) {
                const channelId = window.conversationChat.selectedChannelId ?? window.conversationChat.currentChannel;
                if (channelId !== null && channelId !== undefined) {
                    await window.conversationChat.loadConversations(channelId);
                }
            }
        } else {
            showNotification(data.message || 'Failed to remove label', 'error');
        }
    } catch (error) {
        console.error('Error removing label:', error);
        showNotification('Error removing label', 'error');
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const bgColor = type === 'success' ? '#28a745' : '#dc3545';
    const icon = type === 'success' ? 'check-circle' : 'alert-circle';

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
        z-index: 10000;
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
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// ============================================
// END TAG MANAGEMENT FUNCTIONS
// ============================================

// ============================================
// CACHE BUSTING - DISABLED (causing reload issues)
// ============================================
// Cache busting temporarily disabled to prevent infinite reload loops
// To force a cache clear, users should manually hard refresh (Ctrl+Shift+R)
console.log('✅ Chat interface loaded - v1.2.0_SEARCH_RANKING');


    </script>

@endsection
