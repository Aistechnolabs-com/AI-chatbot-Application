@extends('layouts.master')

@section('title', 'Conversations')

@push('styles')
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">

<!-- Quill Rich Text Editor -->
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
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

/* Message content wrapper - constrains bubble width */
.message-content {
    max-width: 70%;
    overflow-wrap: break-word;
    word-break: break-word;
}

/* Message bubble with time inside */
.message-bubble {
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
    padding: 6px 8px 4px 8px !important;
    margin-bottom: 0 !important;
    min-width: 80px;
    max-width: 100%;
    overflow-wrap: break-word;
    word-break: break-word;
}

.message-text {
    word-wrap: break-word;
    word-break: break-word;
    overflow-wrap: break-word;
    white-space: pre-wrap;
    margin-bottom: 0;
    line-height: 1.4;
    max-width: 100%;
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

/* Message attachments - WhatsApp-like style */
.message-attachments {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 4px;
    max-width: 320px;
}

.attachment-item {
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.2s;
}

.attachment-link {
    display: block;
    text-decoration: none;
    color: inherit;
}

/* Image & Video attachments - WhatsApp style */
.attachment-image,
.attachment-video {
    position: relative;
    background: #f0f0f0;
}

.attachment-image .attachment-link,
.attachment-video .attachment-link {
    position: relative;
    display: block;
}

.attachment-thumbnail {
    width: 100%;
    max-width: 320px;
    height: auto;
    max-height: 400px;
    object-fit: contain;
    display: block;
    background: #000;
    border-radius: 8px;
}

.attachment-video-player {
    width: 100%;
    max-width: 320px;
    height: auto;
    max-height: 400px;
    display: block;
    background: #000;
    border-radius: 8px;
}

.attachment-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    opacity: 0;
    border-radius: 8px;
}

.attachment-image:hover .attachment-overlay,
.attachment-video:hover .attachment-overlay {
    background: rgba(0, 0, 0, 0.4);
    opacity: 1;
}

.attachment-overlay i {
    color: white;
    font-size: 40px;
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
}

.attachment-video-overlay {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0, 0, 0, 0.6);
    border-radius: 50%;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}

.attachment-video-overlay i {
    color: white;
    font-size: 30px;
    margin-left: 4px;
}

/* File attachments (PDF, DOC, etc.) - WhatsApp style */
.attachment-file {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 8px;
    min-width: 260px;
}

.attachment-file .attachment-link {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    gap: 10px;
}

.attachment-file:hover {
    background: rgba(255, 255, 255, 1);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.attachment-icon-wrapper {
    width: 42px;
    height: 42px;
    background: #f0f0f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.attachment-icon {
    font-size: 28px;
    color: #667781;
}

.attachment-icon.pdf {
    color: #dc3545;
}

.attachment-icon.doc {
    color: #0066cc;
}

.attachment-icon.xls {
    color: #107c41;
}

.attachment-icon.ppt {
    color: #d04423;
}

.attachment-icon.mdi-image-broken {
    color: #999;
}

.attachment-info {
    flex: 1;
    min-width: 0;
    padding: 0;
}

.attachment-name {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: #111b21;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
}

.attachment-size {
    display: block;
    font-size: 12px;
    color: #667781;
}

.attachment-download-icon {
    font-size: 22px;
    color: #8696a0;
    flex-shrink: 0;
}

.attachment-file:hover .attachment-download-icon {
    color: #54656f;
}

/* Adjust attachment styles for outgoing messages */
.message-item.outgoing .attachment-file {
    background: rgba(255, 255, 255, 0.95);
}

.message-item.outgoing .attachment-file:hover {
    background: rgba(255, 255, 255, 1);
}

.message-item.outgoing .attachment-icon-wrapper {
    background: rgba(255, 255, 255, 0.9);
}

.message-item.outgoing .attachment-download-icon {
    color: rgba(0, 0, 0, 0.5);
}

.message-item.outgoing .attachment-file:hover .attachment-download-icon {
    color: rgba(0, 0, 0, 0.7);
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

/* Image Preview Modal - WhatsApp Style */
.image-preview-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.95);
    z-index: 9999;
    display: none;
    flex-direction: column;
}

.image-preview-modal.active {
    display: flex;
}

.image-preview-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(10px);
}

.image-preview-info {
    color: white;
    font-size: 16px;
    font-weight: 500;
}

.image-preview-actions {
    display: flex;
    gap: 10px;
}

.preview-action-btn {
    background: transparent;
    border: none;
    color: white;
    font-size: 24px;
    cursor: pointer;
    padding: 8px;
    border-radius: 50%;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
}

.preview-action-btn:hover {
    background: rgba(255, 255, 255, 0.1);
}

.image-preview-container {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.image-preview-content {
    max-width: 90%;
    max-height: 90%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.image-preview-content img {
    max-width: 100%;
    max-height: 85vh;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
}

.image-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(255, 255, 255, 0.9);
    border: none;
    color: #333;
    font-size: 32px;
    cursor: pointer;
    padding: 15px 12px;
    border-radius: 50%;
    transition: all 0.2s;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
}

.image-nav-btn:hover {
    background: white;
    transform: translateY(-50%) scale(1.1);
}

.image-nav-btn.prev {
    left: 20px;
}

.image-nav-btn.next {
    right: 20px;
}

.image-preview-footer {
    padding: 15px 20px;
    text-align: center;
    color: white;
    font-size: 14px;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(10px);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .image-preview-content {
        max-width: 95%;
        max-height: 95%;
    }

    .image-nav-btn {
        width: 40px;
        height: 40px;
        font-size: 24px;
        padding: 10px 8px;
    }

    .image-nav-btn.prev {
        left: 10px;
    }

    .image-nav-btn.next {
        right: 10px;
    }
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

.search-header-actions {
    display: flex;
    gap: 5px;
}

.btn-clear-history,
.btn-close-suggestions {
    background: none;
    border: none;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
    transition: background 0.2s;
    font-size: 16px;
    line-height: 1;
}

.btn-clear-history {
    color: #dc3545;
}

.btn-clear-history:hover {
    background: #ffe5e5;
}

.btn-close-suggestions {
    color: #6c757d;
}

.btn-close-suggestions:hover {
    background: #e9ecef;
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



/* ============================================
   ATTACHMENT & FORMATTING STYLES
   ============================================ */

/* ============================================
   QUILL RICH TEXT EDITOR CUSTOMIZATION
   ============================================ */

/* Hide Quill's default toolbar - we use our custom one */
.ql-toolbar {
    display: none !important;
}

/* Quill editor container */
.ql-container {
    border: none !important;
    font-family: inherit !important;
    font-size: 14px !important;
}

/* Quill editor content area */
.ql-editor {
    padding: 10px 12px !important;
    min-height: 40px !important;
    max-height: 100px !important;
    overflow-y: auto !important;
    line-height: 1.5 !important;
    border: 1px solid #dee2e6 !important;
    border-radius: 8px !important;
    background: white !important;
    color: #495057 !important;
    word-wrap: break-word !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    white-space: pre-wrap !important;
}

.ql-editor:focus {
    outline: none !important;
    border-color: #8e83a3 !important;
    box-shadow: 0 0 0 0.2rem rgba(142, 131, 163, 0.15) !important;
}

/* Placeholder styling */
.ql-editor.ql-blank::before {
    color: #6c757d !important;
    font-style: normal !important;
    opacity: 0.6 !important;
}

/* Formatted text in editor */
.ql-editor strong {
    font-weight: 700 !important;
}

.ql-editor em {
    font-style: italic !important;
}

/* Remove Quill's default padding/margin */
.ql-editor p {
    margin: 0 !important;
    padding: 0 !important;
}

/* Character Counter */
.character-counter {
    position: absolute;
    bottom: 5px;
    right: 10px;
    font-size: 11px;
    color: #6c757d;
    background: white;
    padding: 2px 6px;
    border-radius: 10px;
    pointer-events: none;
    z-index: 10;
}

.character-counter.warning {
    color: #ff9800;
    font-weight: 600;
}

.character-counter.danger {
    color: #dc3545;
    font-weight: 700;
}

/* Formatting Toolbar */
.formatting-toolbar {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 8px 12px;
    background: linear-gradient(to bottom, #ffffff, #f8f9fa);
    border-bottom: 1px solid #e0e0e0;
    border-radius: 0;
    animation: slideDown 0.2s ease-out;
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

.format-btn {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 6px 10px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
}

.format-btn:hover {
    background: #f0f0f0;
    border-color: #8e83a3;
    transform: translateY(-1px);
}

.format-btn:active {
    transform: translateY(0);
}

.format-btn.active {
    background: #8e83a3;
    color: white;
    border-color: #8e83a3;
    box-shadow: 0 0 0 3px rgba(142, 131, 163, 0.3);
    transform: scale(1.05);
}

/* Pulse animation for active formatting mode */
@keyframes pulse {
    0%, 100% {
        box-shadow: 0 0 0 3px rgba(142, 131, 163, 0.3);
    }
    50% {
        box-shadow: 0 0 0 6px rgba(142, 131, 163, 0.15);
    }
}

.format-btn.active {
    animation: pulse 2s ease-in-out infinite;
}

.format-btn i {
    font-size: 18px;
}

.toolbar-divider {
    width: 1px;
    height: 24px;
    background: #dee2e6;
    margin: 0 4px;
}

/* Attachment Preview Area */
.attachment-preview-area {
    padding: 12px;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    animation: slideDown 0.2s ease-out;
}

.attachment-preview-content {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
    position: relative;
}

.preview-thumbnail {
    width: 60px;
    height: 60px;
    border-radius: 6px;
    overflow: hidden;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.preview-thumbnail img,
.preview-thumbnail video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-thumbnail .file-icon {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}

.preview-thumbnail .file-icon i {
    font-size: 32px;
    color: #8e83a3;
}

.preview-info {
    flex: 1;
    min-width: 0;
}

.preview-filename {
    font-size: 14px;
    font-weight: 500;
    color: #495057;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 4px;
}

.preview-filesize {
    font-size: 12px;
    color: #6c757d;
}

.btn-remove-attachment {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #dc3545;
    color: white;
    border: none;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    padding: 0;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.btn-remove-attachment:hover {
    background: #c82333;
    transform: scale(1.1);
}

.btn-remove-attachment i {
    font-size: 20px;
}

/* WhatsApp 24-Hour Window Notification Banner */
.whatsapp-window-notification {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-left: 4px solid #ffc107;
    padding: 12px 16px;
    margin: 0;
    display: flex;
    align-items: center;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    animation: slideDown 0.3s ease-out;
}

.whatsapp-window-notification.expired {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    border-left-color: #dc3545;
}

.whatsapp-window-notification.active {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-left-color: #28a745;
}

.whatsapp-window-notification .notification-content {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
}

.whatsapp-window-notification i.mdi-information-outline {
    font-size: 24px;
    color: #856404;
    flex-shrink: 0;
}

.whatsapp-window-notification.expired i.mdi-information-outline {
    color: #721c24;
}

.whatsapp-window-notification.active i.mdi-information-outline {
    color: #155724;
}

.whatsapp-window-notification .notification-text {
    flex: 1;
    font-size: 13px;
    color: #856404;
    line-height: 1.4;
}

.whatsapp-window-notification.expired .notification-text {
    color: #721c24;
}

.whatsapp-window-notification.active .notification-text {
    color: #155724;
}

.whatsapp-window-notification .notification-text strong {
    font-weight: 600;
    display: block;
    margin-bottom: 2px;
}

.whatsapp-window-notification .btn {
    flex-shrink: 0;
    font-size: 13px;
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.whatsapp-window-notification .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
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

/* Mobile responsive */
@media (max-width: 767.98px) {
    .whatsapp-window-notification {
        padding: 10px 12px;
    }

    .whatsapp-window-notification .notification-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }

    .whatsapp-window-notification .btn {
        width: 100%;
    }
}

/* Input Container Updates */
/* .message-input-area {
    background: white;
    border-top: 1px solid #e0e0e0;
} */

.btn-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    padding: 0;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: white;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-icon:hover {
    background: #f8f9fa;
    border-color: #8e83a3;
    transform: translateY(-1px);
}

.btn-icon:active {
    transform: translateY(0);
}

.btn-icon i {
    font-size: 20px;
    color: #6c757d;
}

.btn-icon:hover i {
    color: #8e83a3;
}

.attachment-btn i {
    font-size: 22px;
}

.format-toggle-btn.active {
    background: #8e83a3;
    border-color: #8e83a3;
}

.format-toggle-btn.active i {
    color: white;
}

/* Mobile/Desktop visibility for input buttons */
.mobile-only-menu {
    display: none; /* Hidden on desktop */
}

.desktop-only-btn {
    display: flex; /* Visible on desktop */
}

/* Mobile responsive - show three-dot menu, hide individual buttons */
@media (max-width: 767.98px) {
    .mobile-only-menu {
        display: block; /* Show on mobile */
        position: relative;
    }

    .desktop-only-btn {
        display: none !important; /* Hide on mobile */
    }

    .input-container {
        position: relative;
        overflow: visible !important;
    }
}

/* Ensure parent containers allow overflow */
.message-input-area {
    position: relative;
    overflow: visible !important;
    z-index: 100;
}

/* Dropdown menu styling */
.mobile-only-menu {
    position: relative;
}

.mobile-only-menu.dropup .dropdown-menu {
    min-width: 220px;
    max-height: 400px;
    overflow-y: auto;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    border: 1px solid #dee2e6;
    padding: 8px 0;
    position: absolute !important;
    bottom: 100% !important;
    top: auto !important;
    left: 0 !important;
    right: auto !important;
    margin-bottom: 8px !important;
    transform: none !important;
    z-index: 9999 !important;
    background: white;
    inset: auto auto 100% 0 !important;
}

.mobile-only-menu .dropdown-header {
    padding: 8px 16px;
    font-size: 12px;
    font-weight: 600;
    color: #8e83a3;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.mobile-only-menu .dropdown-divider {
    margin: 8px 0;
    border-color: #e9ecef;
}

.mobile-only-menu .dropdown-item {
    padding: 10px 16px;
    font-size: 14px;
    color: #495057;
    transition: all 0.2s ease;
    cursor: pointer;
}

.mobile-only-menu .dropdown-item:hover {
    background-color: #f8f9fa;
    color: #8e83a3;
}

.mobile-only-menu .dropdown-item:active {
    background-color: #e9ecef;
    color: #8e83a3;
}

.mobile-only-menu .dropdown-item i {
    font-size: 18px;
    vertical-align: middle;
    color: #6c757d;
}

.mobile-only-menu .dropdown-item:hover i {
    color: #8e83a3;
}

.message-input {
    flex: 1;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 14px;
    line-height: 1.5;
    max-height: 150px;
    min-height: 40px;
    transition: border-color 0.2s ease;
}

.message-input:focus {
    outline: none;
    border-color: #8e83a3;
    box-shadow: 0 0 0 0.2rem rgba(142, 131, 163, 0.15);
}

.send-btn {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    padding: 0;
    background: #8e83a3;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.send-btn:hover {
    background: #7a6f91;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(142, 131, 163, 0.3);
}

.send-btn:active {
    transform: translateY(0);
}

.send-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

/* .send-btn i {
    font-size: 16px;
    color: white;
} */

/* Formatted Text in Messages */
.message-text strong,
.message-text b {
    font-weight: 700;
    color: inherit;
}

.message-text em,
.message-text i {
    font-style: italic;
}

/* Links in messages - clickable and styled */
.message-text a {
    color: #007bff;
    text-decoration: underline;
    word-break: break-word;
    cursor: pointer;
}

.message-text a:hover {
    color: #0056b3;
    text-decoration: underline;
}

/* Message Attachments */
.message-attachment {
    margin-top: 8px;
    max-width: 300px;
}

.message-attachment img {
    width: 100%;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.2s ease;
}

.message-attachment img:hover {
    transform: scale(1.02);
}

.message-attachment video {
    width: 100%;
    border-radius: 8px;
    max-height: 300px;
}

.message-attachment .file-attachment {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.message-attachment .file-attachment .file-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 8px;
}

.message-attachment .file-attachment .file-icon i {
    font-size: 24px;
}

.message-attachment .file-attachment .file-details {
    flex: 1;
    min-width: 0;
}

.message-attachment .file-attachment .file-name {
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
}

.message-attachment .file-attachment .file-size {
    font-size: 11px;
    opacity: 0.7;
}

.message-attachment .file-attachment .download-btn {
    padding: 6px 12px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.message-attachment .file-attachment .download-btn:hover {
    background: rgba(255, 255, 255, 0.3);
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .formatting-toolbar {
        overflow-x: auto;
        flex-wrap: nowrap;
        padding: 6px 8px;
        -webkit-overflow-scrolling: touch;
    }

    .formatting-toolbar::-webkit-scrollbar {
        height: 4px;
    }

    .formatting-toolbar::-webkit-scrollbar-thumb {
        background: #dee2e6;
        border-radius: 2px;
    }

    .format-btn {
        flex-shrink: 0;
        min-width: 32px;
        height: 32px;
        padding: 4px 8px;
    }

    .format-btn i {
        font-size: 16px;
    }

    .message-content {
        max-width: 85%;
    }

    .attachment-preview-content {
        padding: 8px;
    }

    .preview-thumbnail {
        width: 50px;
        height: 50px;
    }

    .preview-filename {
        font-size: 13px;
    }

    .preview-filesize {
        font-size: 11px;
    }

    .input-container {
        padding: 8px;
        gap: 6px;
    }

    .btn-icon {
        width: 36px;
        height: 36px;
    }

    .btn-icon i {
        font-size: 18px;
    }

    .send-btn {
        width: 36px;
        height: 36px;
    }

    .message-input {
        font-size: 13px;
        padding: 8px 10px;
    }
}

/* Loading State */
.sending-attachment {
    opacity: 0.6;
    pointer-events: none;
}

.sending-attachment::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 24px;
    height: 24px;
    border: 3px solid rgba(142, 131, 163, 0.3);
    border-top-color: #8e83a3;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: translate(-50%, -50%) rotate(360deg); }
}

/* Emoji Picker Placeholder */
.emoji-picker {
    position: absolute;
    bottom: 100%;
    right: 0;
    margin-bottom: 8px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    display: none;
    z-index: 1000;
}

.emoji-picker.show {
    display: block;
    animation: slideDown 0.2s ease-out;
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
                        <button class="btn btn-outline-primary btn-sm" id="filterToggleBtn" title="Open Filters">
                            <i class="mdi mdi-filter-variant"></i>
                            <span class="filter-badge" id="filterBadge" style="display: none;">0</span>
                        </button>
                        <div class="search-container flex-grow-1 position-relative">
                            <input type="text" class="form-control search-input" placeholder="Search conversations..." id="searchConversations" autocomplete="off">
                            <i class="mdi mdi-magnify search-icon"></i>
                            <!-- Search Suggestions Dropdown -->
                            <div class="search-suggestions-dropdown" id="searchSuggestions" style="display: none;">
                                <div class="search-suggestions-header">
                                    <span>Recent Searches</span>
                                    <div class="search-header-actions">
                                        <button class="btn-clear-history" id="clearSearchHistory" title="Clear history">
                                            <i class="mdi mdi-delete-outline"></i>
                                        </button>
                                        <button class="btn-close-suggestions" id="closeSearchSuggestions" title="Close">
                                            <i class="mdi mdi-close"></i>
                                        </button>
                                    </div>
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

                <!-- 24-Hour Window Notification Banner -->
                <div class="whatsapp-window-notification" id="whatsappWindowNotification" style="display: none;">
                    <div class="notification-content">
                        <i class="mdi mdi-information-outline"></i>
                        <div class="notification-text">
                            {{-- <strong>WhatsApp 24-Hour Window:</strong> --}}
                            <span id="windowStatusText">You can send messages freely within 24 hours of the last customer message.</span>
                        </div>
                        <button class="btn btn-sm btn-light" id="sendTemplateBtn" style="display: none;" onclick="openWhatsAppTemplateModal()">
                            <i class="mdi mdi-file-document-outline"></i> Send Template
                        </button>
                    </div>
                </div>

               {{-- <div class="message-input-area" id="messageInputArea" style="display: none;">
                    <div class="input-container"> --}}
                        {{-- <button class="btn btn-outline-secondary attachment-btn" title="Attach file">
                            <i class="mdi mdi-paperclip"></i>
                        </button> --}}
                        <!-- <input type="text" class="form-control message-input" placeholder="Type a message..." id="messageInput"> -->
                         {{-- <textarea class="form-control message-input" placeholder="Type a message..." id="messageInput" rows="2" style="resize: none; overflow-y: auto;"></textarea>
                        <button class="btn send-btn" id="sendButton" title="Send as User">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>  --}}
                <div class="message-input-area" id="messageInputArea" style="display: none;">

    <!-- Formatting Toolbar (Hidden by default) -->
    <div class="formatting-toolbar" id="formattingToolbar" style="display: none;">
        <button class="format-btn" data-format="bold" title="Bold (Ctrl+B)" type="button">
            <i class="mdi mdi-format-bold"></i>
        </button>
        <button class="format-btn" data-format="italic" title="Italic (Ctrl+I)" type="button">
            <i class="mdi mdi-format-italic"></i>
        </button>
        {{-- <button class="format-btn" data-format="underline" title="Underline (Ctrl+U)" type="button">
            <i class="mdi mdi-format-underline"></i>
        </button>
        --}}
        {{-- <button class="format-btn" data-format="strikethrough" title="Strikethrough" type="button">
            <i class="mdi mdi-format-strikethrough"></i>
        </button>
        <div class="toolbar-divider"></div>
        <button class="format-btn" data-format="link" title="Insert Link" type="button">
            <i class="mdi mdi-link-variant"></i>
        </button> --}}
        {{-- <button class="format-btn" data-format="emoji" title="Emoji" type="button">
            <i class="mdi mdi-emoticon-happy-outline"></i>
        </button> --}}
    </div>

                    <!-- Attachment Preview Area (Hidden by default) -->
                    <div class="attachment-preview-area" id="attachmentPreviewArea" style="display: none;">
                        <div class="attachment-preview-content">
                            <div class="preview-thumbnail" id="previewThumbnail">
                                <!-- Preview will be inserted here -->
                            </div>
                            <div class="preview-info">
                                <div class="preview-filename" id="previewFilename">filename.pdf</div>
                                <div class="preview-filesize" id="previewFilesize">2.5 MB</div>
                            </div>
                            <button class="btn-remove-attachment" onclick="removeAttachment()" type="button" title="Remove attachment">
                                <i class="mdi mdi-close-circle"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Main Input Container -->
                    <div class="input-container">
                        <!-- Hidden File Input -->
                        <input type="file" id="fileInput" style="display: none;"
                               accept="image/jpg,image/jpeg,image/png,image/webp,image/gif,application/pdf"
                               multiple
                               onchange="handleFileSelect(event)">

                        <!-- Three-dot Menu (Mobile Only) -->
                        <div class="btn-group dropup mobile-only-menu">
                            <button class="btn btn-icon" type="button" data-bs-toggle="dropdown" data-bs-auto-close="true" data-bs-display="static" aria-expanded="false" title="More options">
                                <i class="mdi mdi-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('fileInput').click();">
                                        <i class="mdi mdi-paperclip me-2"></i> Attach File
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li class="dropdown-header">Text Formatting</li>
                                <li>
                                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); applyTextFormatting('bold');">
                                        <i class="mdi mdi-format-bold me-2"></i> Bold
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); applyTextFormatting('italic');">
                                        <i class="mdi mdi-format-italic me-2"></i> Italic
                                    </a>
                                </li>


                            </ul>
                        </div>

                        <!-- Attachment Button (Desktop Only) -->
                        <button class="btn btn-icon attachment-btn desktop-only-btn" title="Attach file" type="button"
                                onclick="document.getElementById('fileInput').click()">
                            <i class="mdi mdi-paperclip"></i>
                        </button>

                        <!-- Format Toggle Button (Desktop Only) -->
                        <button class="btn btn-icon format-toggle-btn desktop-only-btn" title="Text formatting" type="button"
                                onclick="toggleFormattingToolbar()">
                            <i class="mdi mdi-format-text"></i>
                        </button>

                        <!-- Quill Rich Text Editor Container -->
                        <div id="quillEditorContainer" style="flex: 1; position: relative;">
                            <div id="messageInput"></div>
                            <div class="character-counter" id="characterCounter">
                                <span id="charCount">0</span> / 2000
                            </div>
                        </div>

                        <!-- Send Button -->
                        <button class="btn send-btn" id="sendButton" title="Send" type="button">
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

    <!-- Image Preview Modal (WhatsApp Style) -->
    <div class="image-preview-modal" id="imagePreviewModal">
        <div class="image-preview-header">
            <div class="image-preview-info">
                <span id="imagePreviewFilename">Image</span>
            </div>
            <div class="image-preview-actions">
                <button class="preview-action-btn" id="downloadImageBtn" title="Download">
                    <i class="mdi mdi-download"></i>
                </button>
                <button class="preview-action-btn" id="closeImagePreviewBtn" title="Close">
                    <i class="mdi mdi-close"></i>
                </button>
            </div>
        </div>
        <div class="image-preview-container">
            <button class="image-nav-btn prev" id="prevImageBtn" style="display: none;">
                <i class="mdi mdi-chevron-left"></i>
            </button>
            <div class="image-preview-content">
                <img id="previewImage" src="" alt="Preview">
            </div>
            <button class="image-nav-btn next" id="nextImageBtn" style="display: none;">
                <i class="mdi mdi-chevron-right"></i>
            </button>
        </div>
        <div class="image-preview-footer">
            <span id="imageCounter"></span>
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

    <!-- Filter Sidebar -->
    <div class="filter-sidebar" id="filterSidebar">
        <div class="filter-sidebar-header">
            <h5 class="mb-0">
                <i class="mdi mdi-filter-variant me-2"></i>Filters
            </h5>
            <button type="button" class="btn-close" id="closeFilterSidebarBtn"></button>
        </div>

        <div class="filter-sidebar-body">
            <!-- Active Filters Summary -->
            <div class="active-filters-summary mb-3" id="activeFiltersSummary" style="display: none;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted fw-bold">Active Filters</small>
                    <button class="btn btn-sm btn-link text-danger p-0" id="clearAllFiltersLink">
                        <i class="mdi mdi-close-circle"></i> Clear All
                    </button>
                </div>
                <div class="active-filters-list" id="activeFiltersList"></div>
            </div>

            <!-- Tags Filter -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="tags">
                    <i class="mdi mdi-tag"></i>
                    <span>Tags</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-tags">
                    <div id="tagsFilterList" class="filter-options-list">
                        <div class="text-center text-muted small">
                            <i class="mdi mdi-loading mdi-spin"></i> Loading...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Labels Filter -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="labels">
                    <i class="mdi mdi-label"></i>
                    <span>Labels</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-labels">
                    <div id="labelsFilterList" class="filter-options-list">
                        <div class="text-center text-muted small">
                            <i class="mdi mdi-loading mdi-spin"></i> Loading...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Agent Filter -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="agents">
                    <i class="mdi mdi-account-group"></i>
                    <span>Agents</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-agents">
                    <div id="agentsFilterList" class="filter-options-list">
                        <div class="text-center text-muted small">
                            <i class="mdi mdi-loading mdi-spin"></i> Loading...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Date & Time Filters -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="datetime">
                    <i class="mdi mdi-calendar-clock"></i>
                    <span>Date & Time</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-datetime">
                    <div class="filter-options-list">
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-today" value="today">
                            <label for="date-today">Today's conversations</label>
                        </div>
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-24h" value="24h">
                            <label for="date-24h">Last 24 Hours</label>
                        </div>
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-7d" value="7d">
                            <label for="date-7d">Last 7 Days</label>
                        </div>
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-custom" value="custom">
                            <label for="date-custom">Custom Range</label>
                        </div>
                        <div class="custom-date-range mt-2" id="customDateRange" style="display: none;">
                            <div class="mb-2">
                                <label class="form-label small">From</label>
                                <input type="date" class="form-control form-control-sm" id="dateFrom">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small">To</label>
                                <input type="date" class="form-control form-control-sm" id="dateTo">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Client Response Filter -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="response">
                    <i class="mdi mdi-clock-alert-outline"></i>
                    <span>Client Response</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-response">
                    <div class="filter-options-list">
                        <div class="filter-option">
                            <input type="checkbox" id="no-response-24h" value="24h">
                            <label for="no-response-24h">Not responded in 24 hours</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Channel Filters -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="channels">
                    <i class="mdi mdi-message-processing"></i>
                    <span>Channels</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-channels">
                    <div class="filter-options-list" id="channelsFilterList">
                        <div class="filter-option">
                            <input type="checkbox" id="channel-whatsapp" value="whatsapp">
                            <label for="channel-whatsapp">
                                <i class="mdi mdi-whatsapp"></i> WhatsApp
                            </label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="channel-telegram" value="telegram">
                            <label for="channel-telegram">
                                <i class="mdi mdi-telegram"></i> Telegram
                            </label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="channel-instagram" value="instagram">
                            <label for="channel-instagram">
                                <i class="mdi mdi-instagram"></i> Instagram
                            </label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="channel-facebook" value="facebook">
                            <label for="channel-facebook">
                                <i class="mdi mdi-facebook"></i> Facebook
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Settings Filters -->
            <div class="filter-section">
                <div class="filter-section-header" data-section="ai">
                    <i class="mdi mdi-robot"></i>
                    <span>AI Settings</span>
                    <i class="mdi mdi-chevron-down ms-auto"></i>
                </div>
                <div class="filter-section-content" id="filter-ai">
                    <div class="filter-options-list">
                        <div class="filter-option">
                            <input type="checkbox" id="ai-conversation-on" value="on">
                            <label for="ai-conversation-on">AI Conversation ON</label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="ai-conversation-off" value="off">
                            <label for="ai-conversation-off">AI Conversation OFF</label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="ai-followup-on" value="on">
                            <label for="ai-followup-on">AI Followup ON</label>
                        </div>
                        <div class="filter-option">
                            <input type="checkbox" id="ai-followup-off" value="off">
                            <label for="ai-followup-off">AI Followup OFF</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-sidebar-footer">
            <button class="btn btn-outline-secondary w-100 mb-2" id="resetFiltersBtn">
                <i class="mdi mdi-refresh"></i> Reset Filters
            </button>
            <button class="btn btn-primary w-100" id="applyFiltersBtn">
                <i class="mdi mdi-check"></i> Apply Filters
            </button>
        </div>
    </div>

    <!-- Filter Sidebar Overlay -->
    <div class="filter-sidebar-overlay" id="filterSidebarOverlay"></div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="{{ asset('js/conversation-filters.js') }}?v={{ time() }}"></script>

<script>
    const ATTACHMENT_STORAGE_KEY = 'conversation_attachment_drafts';
    const ATTACHMENT_STORAGE_LIMIT = 4 * 1024 * 1024; // Approx. 4MB serialized limit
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
            this.attachmentDrafts = this.loadAttachmentDrafts(); // Load attachment drafts
            this.draftSaveTimeout = null;     // Debounce timer for draft saving
            this.isSwitchingConversation = false; // Prevent rapid conversation switching

            // Hybrid search properties
            this.searchTimeout = null;        // Debounce timer for client search
            this.deepSearchTimeout = null;    // Debounce timer for server search
            this.isDeepSearching = false;     // Flag to prevent duplicate searches
            this.currentSearchQuery = '';     // Current search query
            this.searchHistoryTimeout = null; // Debounce timer for saving search history
            this.searchHistory = this.loadSearchHistory(); // Load search history from localStorage
            this.searchCache = {};            // Cache for search results
            this.searchMatchingIds = [];      // IDs of conversations that match current search
            this.isSendingMessage = false;    // Prevent duplicate sends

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
            this.initializeFilters();
            // No polling — real-time takes over
        }

        /**
         * Initialize conversation filters integration
         */
        initializeFilters() {
            // Wait for conversationFilters to be available
            const initInterval = setInterval(() => {
                if (window.conversationFilters) {
                    clearInterval(initInterval);

                    // Register callbacks
                    window.conversationFilters.onApply((filterState) => {
                        console.log('Filters applied:', filterState);
                        this.applyFilter(this.currentFilter);
                    });

                    window.conversationFilters.onClear(() => {
                        console.log('Filters cleared');
                        this.applyFilter(this.currentFilter);
                    });

                    // Bind section toggle click handlers
                    document.querySelectorAll('.filter-section-header').forEach(header => {
                        header.addEventListener('click', function() {
                            const sectionName = this.getAttribute('data-section');
                            if (sectionName && window.conversationFilters) {
                                window.conversationFilters.toggleSection(sectionName);
                            }
                        });
                    });

                    // Bind apply and reset buttons
                    document.getElementById('applyFiltersBtn')?.addEventListener('click', () => {
                        window.conversationFilters.apply();
                    });

                    document.getElementById('resetFiltersBtn')?.addEventListener('click', () => {
                        window.conversationFilters.clear();
                    });

                    // Bind close button
                    document.getElementById('closeFilterSidebarBtn')?.addEventListener('click', () => {
                        window.conversationFilters.close();
                    });

                    // Bind clear all link in summary
                    document.getElementById('clearAllFiltersLink')?.addEventListener('click', () => {
                        window.conversationFilters.clear();
                    });

                    console.log('✅ Conversation filters initialized');
                }
            }, 100);

            // Safety timeout
            setTimeout(() => clearInterval(initInterval), 5000);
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
            this.clearAttachmentDraft(conversationId);
        }

        /* ---------- Attachment Draft Management ---------- */

        loadAttachmentDrafts() {
            try {
                const stored = localStorage.getItem(ATTACHMENT_STORAGE_KEY);
                return stored ? JSON.parse(stored) : {};
            } catch (e) {
                console.error('Error loading attachment drafts:', e);
                return {};
            }
        }

        saveAttachmentDrafts() {
            try {
                localStorage.setItem(ATTACHMENT_STORAGE_KEY, JSON.stringify(this.attachmentDrafts));
            } catch (e) {
                console.error('Error saving attachment drafts:', e);
            }
        }

        async saveAttachmentDraft(conversationId, files = []) {
            if (!conversationId) return;
            const convId = String(conversationId);

            if (!files || files.length === 0) {
                delete this.attachmentDrafts[convId];
                this.saveAttachmentDrafts();
                return;
            }

            try {
                const serialized = await serializeFilesForStorage(files);
                const payloadSize = calculateSerializedAttachmentSize(serialized);

                if (payloadSize > ATTACHMENT_STORAGE_LIMIT) {
                    console.warn(
                        `Attachment draft for conversation ${convId} exceeds storage limit (${payloadSize} bytes). Clearing stored attachments.`
                    );
                    delete this.attachmentDrafts[convId];
                } else {
                    this.attachmentDrafts[convId] = serialized;
                }

                this.saveAttachmentDrafts();
            } catch (error) {
                console.error('Error saving attachment draft:', error);
            }
        }

        getAttachmentDraft(conversationId) {
            if (!conversationId) return [];
            const convId = String(conversationId);
            return this.attachmentDrafts[convId] || [];
        }

        clearAttachmentDraft(conversationId) {
            if (!conversationId) return;
            const convId = String(conversationId);
            if (this.attachmentDrafts[convId]) {
                delete this.attachmentDrafts[convId];
                this.saveAttachmentDrafts();
            }
        }

        async restoreAttachmentsForConversation(conversationId) {
            suppressAttachmentPersistence = true;
            try {
                const stored = this.getAttachmentDraft(conversationId);
                if (!stored || stored.length === 0) {
                    selectedFiles = [];
                    showAllFilePreviews();
                    return;
                }

                const restoredFiles = await deserializeFilesFromStorage(stored);
                selectedFiles = restoredFiles.slice(0, MAX_ATTACHMENTS);
                showAllFilePreviews();
            } catch (error) {
                console.error('Error restoring attachment drafts:', error);
                selectedFiles = [];
                showAllFilePreviews();
            } finally {
                suppressAttachmentPersistence = false;
            }
        }

        persistAttachmentDraftSnapshot(filesSnapshot = []) {
            if (!this.activeConversation) return;
            this.saveAttachmentDraft(this.activeConversation, filesSnapshot);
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

            // Normalize query: trim whitespace and convert to lowercase for comparison
            const normalizedQuery = query.trim();
            if (normalizedQuery.length < 2) return;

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

            // Keep only last 10 searches
            this.searchHistory = this.searchHistory.slice(0, 10);

            this.saveSearchHistory();
        }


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


            // Don't show dropdown if there's no search history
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

                dropdown.style.display = 'none';
                return;
            }

            // Display the search history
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
                // Limit draft preview to 20 characters
                const draftText = this.stripHtmlTags(this.drafts[convId]);
                const truncatedDraft = draftText.length > 20 ? draftText.substring(0, 20) + '...' : draftText;
                previewEl.innerHTML = `<span style="color: #28a745; font-weight: 500;">Draft: </span>${truncatedDraft}`;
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
            if (this.activeConversation && quillEditor) {
                const text = getQuillText();
                if (text) {
                    const html = getQuillHTML();
                    this.saveDraft(this.activeConversation, html);
                }
                this.persistAttachmentDraftSnapshot(Array.from(selectedFiles));
            }
        }

        clearInputBox() {
            // Clear Quill editor
            clearQuillEditor();
            // Clear attachment previews without saving empty state to other conversations
            suppressAttachmentPersistence = true;
            selectedFiles = [];
            showAllFilePreviews();
            suppressAttachmentPersistence = false;
        }

        restoreDraftToInput(conversationId) {
            const draft = this.getDraft(conversationId);

            // Set Quill content
            if (draft) {
                setQuillContent(draft);
            } else {
                clearQuillEditor();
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
            // Clear existing tabs first to prevent duplication
            tabsContainer.innerHTML = '';

            // Add other channel tabs
            tabsContainer.innerHTML = this.channels.map(channel => `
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

            // Apply advanced filters if any are active
            if (window.conversationFilters) {
                const filterState = window.conversationFilters.getState();
                this.conversations = this.applyAdvancedFilters(this.conversations, filterState);
            }

            // Update filter counts
            this.updateFilterCounts();

            this.renderConversations();
        }

        /**
         * Apply advanced filters to filtered conversations
         */
        applyAdvancedFilters(conversations, filterState) {
            if (!filterState) return conversations;

            let filtered = [...conversations];

            // Filter by Tags
            if (filterState.tags && filterState.tags.length > 0) {
                filtered = filtered.filter(c => {
                    if (!c.tags || c.tags.length === 0) return false;
                    return c.tags.some(tag => filterState.tags.includes(tag.id));
                });
            }

            // Filter by Labels
            if (filterState.labels && filterState.labels.length > 0) {
                filtered = filtered.filter(c => {
                    if (!c.labels || c.labels.length === 0) return false;
                    return c.labels.some(label => filterState.labels.includes(label.id));
                });
            }

            // Filter by Agents
            if (filterState.agents && filterState.agents.length > 0) {
                filtered = filtered.filter(c => {
                    return c.assigned_agent_id && filterState.agents.includes(c.assigned_agent_id);
                });
            }

            // Filter by Date Range
            if (filterState.dateRange) {
                const now = new Date();

                if (filterState.dateRange === 'today') {
                    const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                    filtered = filtered.filter(c => {
                        const lastActivity = new Date(c.last_activity || c.last_message_at);
                        return lastActivity >= todayStart;
                    });
                } else if (filterState.dateRange === '24h') {
                    const last24h = new Date(now.getTime() - 24 * 60 * 60 * 1000);
                    filtered = filtered.filter(c => {
                        const lastActivity = new Date(c.last_activity || c.last_message_at);
                        return lastActivity >= last24h;
                    });
                } else if (filterState.dateRange === '7d') {
                    const last7d = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                    filtered = filtered.filter(c => {
                        const lastActivity = new Date(c.last_activity || c.last_message_at);
                        return lastActivity >= last7d;
                    });
                } else if (filterState.dateRange === 'custom') {
                    if (filterState.dateFrom && filterState.dateTo) {
                        const dateFrom = new Date(filterState.dateFrom);
                        const dateTo = new Date(filterState.dateTo);
                        dateTo.setHours(23, 59, 59, 999); // Include entire end date

                        filtered = filtered.filter(c => {
                            const lastActivity = new Date(c.last_activity || c.last_message_at);
                            return lastActivity >= dateFrom && lastActivity <= dateTo;
                        });
                    }
                }
            }

            // Filter by No Response in 24h
            if (filterState.noResponse24h) {
                const last24h = new Date(Date.now() - 24 * 60 * 60 * 1000);
                filtered = filtered.filter(c => {
                    const lastMessage = new Date(c.last_message_at || c.last_activity);
                    return lastMessage < last24h && c.last_message_type === 'incoming';
                });
            }

            // Filter by Channels
            if (filterState.channels && filterState.channels.length > 0) {
                filtered = filtered.filter(c => {
                    const channelType = c.channel?.type?.toLowerCase();
                    return channelType && filterState.channels.includes(channelType);
                });
            }

            // Filter by AI Conversation
            if (filterState.aiConversation) {
                const isOn = filterState.aiConversation === 'on';
                filtered = filtered.filter(c => {
                    return c.contact && c.contact.is_ai_active === isOn;
                });
            }

            // Filter by AI Followup
            if (filterState.aiFollowup) {
                const isOn = filterState.aiFollowup === 'on';
                filtered = filtered.filter(c => {
                    return c.contact && c.contact.ai_followup === isOn;
                });
            }

            console.log('Advanced filters applied:', {
                before: conversations.length,
                after: filtered.length,
                filters: filterState
            });

            return filtered;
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

            // Check if search is active
            const isSearchActive = this.currentSearchQuery && this.currentSearchQuery.length >= 2;

            // Filter conversations based on search
            // Use this.searchMatchingIds which is populated during clientSideSearch
            const conversationsToCount = isSearchActive
                ? this.allConversations.filter(c => this.searchMatchingIds.includes(c.id))
                : this.allConversations;

            console.log('🔢 Counting from:', conversationsToCount.length, 'conversations (search active:', isSearchActive, ')');

            // Count conversations for 'mine' filter
            const mineCount = conversationsToCount.filter(c =>
                c.assigned_agent_id && c.assigned_agent_id === this.currentUserId
            ).length;

            // Count conversations for 'unassigned' filter
            const unassignedCount = conversationsToCount.filter(c =>
                !c.assigned_agent_id
            ).length;

            // Count conversations for 'unread' filter
            const unreadCount = conversationsToCount.filter(c =>
                c.unread_count > 0
            ).length;

            // Count conversations for 'missed' filter (same logic as applyFilter)
            const missedCount = conversationsToCount.filter(c => {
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
            const allCount = conversationsToCount.length;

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

                // Strip HTML tags from preview to show plain text
                const plainPreview = c.preview ? this.stripHtmlTags(c.preview) : 'No messages yet';

                // Limit draft preview to 20 characters
                let preview;
                if (showDraft) {
                    const draftText = this.stripHtmlTags(draft);
                    const truncatedDraft = draftText.length > 20 ? draftText.substring(0, 20) + '...' : draftText;
                    preview = `<span style="color: #28a745; font-weight: 500;">Draft: </span>${truncatedDraft}`;
                } else {
                    preview = plainPreview;
                }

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

                // Update the indicator with simple count
                existingIndicator.innerHTML = `
                    <div class="p-2 bg-light border-bottom">
                        <span>
                            <i class="mdi mdi-magnify"></i>
                            <strong>${visibleCount}</strong> result${visibleCount !== 1 ? 's' : ''} for "${this.currentSearchQuery}"
                        </span>
                    </div>
                `;
            }

            // Update filter counts based on search results
            this.updateFilterCounts();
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

            // Deactivate any live formatting before switching
            if (liveFormattingMode) {
                deactivateLiveFormatting();
            }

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

            // Update 24-hour window notification for WhatsApp
            const conversation = this.conversations.find(c => c.id == conversationId);
            if (conversation) {
                update24HourWindowNotification(conversation);
            }

            // Restore draft for the selected conversation (DRY helper)
            this.restoreDraftToInput(conversationId);
            await this.restoreAttachmentsForConversation(conversationId);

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


                // 🔍 DIAGNOSTIC: Log message content and formatting flag
                console.log(`📨 Message ${m.id} (${m.message_type}):`, {
                    content_preview: (m.content || '').substring(0, 100),
                    has_formatting: m.has_formatting,
                    has_html_in_content: /<[^>]+>/.test(m.content || ''),
                    has_markdown_in_content: /[*_~]/.test(m.content || ''),
                    metadata: m.metadata
                });

                // Parse formatted text (HTML from Quill or backend)
                // Use formatted_content (HTML) if available, otherwise use content (markdown)
                const contentToDisplay = m.formatted_content || m.content;
                let messageContent = parseFormattedText(contentToDisplay, m.has_formatting || false);

                // Highlight search terms in message content if there's an active search
                if (this.currentSearchQuery && this.currentSearchQuery.length >= 2) {
                    messageContent = this.highlightSearchTerms(messageContent, this.currentSearchQuery);
                }

                // Render attachments if present
                // ✅ FIX: Check BOTH keys for compatibility (attachments OR uploaded_attachments)
                let attachmentsHtml = '';
                const messageAttachments = m.attachments || m.uploaded_attachments || [];
                if (messageAttachments && messageAttachments.length > 0) {
                    attachmentsHtml = this.renderAttachments(messageAttachments);
                }

                htmlParts.push(`
                    <div class="message-item ${m.message_type}" data-message-id="${m.id}">
                        <div class="message-avatar">${this.getInitials(m.sender.name)}</div>
                        <div class="message-content">
                            <div class="message-bubble">
                                ${attachmentsHtml}
                                ${messageContent ? `<div class="message-text">${messageContent}</div>` : ''}
                                <div class="message-time">
                                    ${this.formatTime(m.created_at)}
                                    ${m.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus, m.error_details) : ''}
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
                    console.log('📨 ConversationMessageSent event received:', e);
                    console.log('📎 Message attachments:', e.message?.uploaded_attachments || 'none');
                    console.log('🔍 Message has_formatting:', e.message?.has_formatting || false);

                    // 🔍 DIAGNOSTIC: Detailed event data inspection
                    console.log('🔍 DIAGNOSTIC: Full event structure:', JSON.stringify(e, null, 2));
                    console.log('🔍 DIAGNOSTIC: Message object:', e.message);
                    console.log('🔍 DIAGNOSTIC: Attachments array:', e.message?.uploaded_attachments);
                    console.log('🔍 DIAGNOSTIC: Attachments count:', e.message?.uploaded_attachments?.length || 0);
                    console.log('🔍 DIAGNOSTIC: Attachments data:',
                        e.message?.uploaded_attachments ?
                        JSON.stringify(e.message.uploaded_attachments, null, 2) :
                        'EMPTY OR UNDEFINED'
                    );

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
                const query = e.target.value;
                this.filterConversations(query);

                // Show suggestions while typing (filtered by current query)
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

            document.getElementById('sendButton').addEventListener('click', () => this.sendMessage());

            // Note: Quill editor handles Enter key in its own keyboard module
            // Draft saving is handled by Quill's text-change event
            // Typing indicator is handled by Quill's text-change event
        }

        handleDraftSave() {
            // Debounce draft saving to avoid excessive localStorage writes
            clearTimeout(this.draftSaveTimeout);
            this.draftSaveTimeout = setTimeout(() => {
                // Double check we're not in the middle of switching
                if (this.activeConversation && !this.isSwitchingConversation && quillEditor) {
                    const text = getQuillText();
                    const conversationId = this.activeConversation; // Store ID before async operations
                    if (text) {
                        const html = getQuillHTML();
                        this.saveDraft(conversationId, html);
                    } else {
                        // Clear draft if text is empty
                        this.clearDraft(conversationId);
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

            // Don't clear search when changing filters - only clear when changing channels
            // this.clearSearch();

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

        /* ---------- Send (with formatting support) ---------- */
        async sendMessage() {
            const sendButton = document.getElementById('sendButton');

            if (this.isSendingMessage) {
                console.log('⚠️ Duplicate send prevented');
                return;
            }

            // Finalize any live formatting before sending
            if (liveFormattingMode) {
                deactivateLiveFormatting();
            }

            // Get content from Quill editor
            const htmlContent = getQuillHTML();
            const textContent = getQuillText();

            // Allow sending if there's either a message or attachments
            if (!textContent && selectedFiles.length === 0) return;
            if (!this.activeConversation) return;

            this.isSendingMessage = true;
            if (sendButton) {
                sendButton.disabled = true;
                sendButton.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';
            }

            try {
                // Get current conversation to check channel type
                const conversation = this.conversations.find(c => c.id == this.activeConversation);
                const channelType = (conversation?.channel?.type || 'web').toLowerCase();

                console.log('📤 SEND MESSAGE - Channel Detection:', {
                    conversation_id: this.activeConversation,
                    channel_type: channelType,
                    channel_name: conversation?.channel?.name,
                    has_text: !!textContent,
                    has_files: selectedFiles.length > 0,
                    html_content_preview: htmlContent.substring(0, 100)
                });

                // ✅ SMART ROUTING: Convert based on channel type
                // BUT: Only convert if there's actual text content
                let contentToSend = '';
                if (textContent && textContent.trim()) {
                    // ✅ CRITICAL FIX: Correct parameter order (channelType, html)
                    contentToSend = convertForChannel(channelType, htmlContent);
                    console.log('📤 Text content converted for channel:', channelType);
                    console.log('📤 Conversion result:', contentToSend.substring(0, 100));
                } else if (selectedFiles.length > 0) {
                    // ✅ FIX: Image-only message - send empty content, not converted HTML
                    contentToSend = '';
                    console.log('📤 Image-only message - no text conversion');
                } else {
                    contentToSend = htmlContent; // Fallback
                }

                console.log('📤 SEND MESSAGE - After Conversion:', {
                    has_text: !!textContent,
                    original: htmlContent.substring(0, 100),
                    converted: contentToSend.substring(0, 100),
                    channel: channelType
                });

                // Determine content type based on attachments
                let contentType = 'text';
                if (selectedFiles.length > 0) {
                    const firstFile = selectedFiles[0];
                    if (firstFile.type.startsWith('image/')) {
                        contentType = 'image';
                    } else if (firstFile.type === 'application/pdf') {
                        contentType = 'file';
                    }
                }

                // Use FormData if there are attachments, otherwise use JSON
                let res;

                if (selectedFiles.length > 0) {
                    // Send with FormData (for file uploads)
                    const formData = new FormData();
                    formData.append('content', contentToSend || '');  // Empty string for image-only
                    formData.append('content_type', contentType);

                    // ✅ FIX: Only set has_formatting if there's actual text
                    if (textContent && textContent.trim()) {
                        formData.append('has_formatting', 'true');
                        formData.append('formatted_content', htmlContent || '');
                    } else {
                        formData.append('has_formatting', 'false');
                        formData.append('formatted_content', '');
                    }

                    formData.append('channel_type', channelType || '');

                    // Append all selected files
                    selectedFiles.forEach((file, index) => {
                        formData.append('attachments[]', file);
                        console.log(`📎 Attaching file ${index + 1}:`, file.name, formatFileSize(file.size));
                    });

                    res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: formData
                    });
                } else {
                    // Send as JSON (text only - no attachments)
                    const requestBody = {
                        content: contentToSend,
                        content_type: contentType,
                        has_formatting: !!(textContent && textContent.trim()),  // Only true if there's text
                        formatted_content: (textContent && textContent.trim()) ? htmlContent : '',
                        channel_type: channelType
                    };

                    res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify(requestBody)
                    });
                }

                const data = await res.json();

                if (data.success) {
                    // Add message to UI immediately for sender (don't wait for WebSocket)
                    if (data.message) {
                        console.log('📨 Adding sent message to UI:', data.message);
                        this.addMessageToUI(data.message);
                    }

                    // Clear Quill editor
                    clearQuillEditor();

                    // Clear draft after sending
                    this.clearDraft(this.activeConversation);

                    // Reset file attachments if any
                    if (selectedFiles.length > 0) {
                        removeAttachment(); // This will clear all files
                        console.log('✅ Attachments sent successfully:', data.attachment_count || 0, 'files');
                    }

                    // Hide formatting toolbar and reset state
                    const toolbar = document.getElementById('formattingToolbar');
                    if (toolbar) toolbar.style.display = 'none';
                    isFormattingToolbarVisible = false;

                    // Deactivate any live formatting
                    liveFormattingMode = null;
                    formatStartPosition = null;
                    document.querySelectorAll('.format-btn').forEach(btn => btn.classList.remove('active'));

                    console.log('✅ Message sent successfully');
                    // WebSocket will also deliver to other users
                } else {
                    // Handle different error types
                    if (data.requires_assignment) {
                        this.showNotification(data.error, 'warning');
                        document.getElementById('assignToMeBtn').style.display = 'inline-block';
                        document.getElementById('messageInputArea').style.display = 'none';
                    } else if (data.errors) {
                        // Validation errors
                        const errorMessages = Object.values(data.errors).flat().join('\n');
                        this.showTemporaryMessage('Validation failed:\n' + errorMessages, 'error');
                        console.error('Validation errors:', data.errors);
                    } else if (data.invalid_files && data.invalid_files.length > 0) {
                        // File size validation errors
                        let errorMsg = data.error + '\n\n';
                        data.invalid_files.forEach(file => {
                            errorMsg += `• ${file.name}: ${file.size} (max: ${file.max_size})\n`;
                        });
                        this.showTemporaryMessage(errorMsg, 'error');
                        console.error('❌ File size validation failed:', data.invalid_files);
                    } else {
                        this.showTemporaryMessage('Failed to send message: ' + (data.error || 'Unknown error'), 'error');
                    }
                }
            } catch (e) {
                console.error('Send error:', e);
                this.showTemporaryMessage('Error sending message.', 'error');
            } finally {
                this.isSendingMessage = false;
                if (sendButton) {
                    sendButton.disabled = false;
                    sendButton.innerHTML = '<i class="fa fa-paper-plane" aria-hidden="true"></i>';
                }
            }
        }

        /* ---------- Check if text has formatting ---------- */
        hasFormatting(content) {
            if (!content) return false;
            // Check if content has HTML tags (indicating formatting)
            return /<\/?[a-z][\s\S]*>/i.test(content);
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


            // First, search through ALL conversations to find matches
            this.searchMatchingIds = [];
            this.allConversations.forEach(conversation => {
                const name = (conversation.contact?.name || conversation.client?.name || '').toLowerCase();
                const preview = (conversation.preview || '').toLowerCase();
                const channel = (conversation.channel?.name || '').toLowerCase();
                const email = (conversation.contact?.email || '').toLowerCase();
                const phone = (conversation.contact?.phone || '').toLowerCase();

                // Search in tags
                const tags = Array.from(item.querySelectorAll('.conversation-tag-name'))
                    .map(t => t.textContent.toLowerCase()).join(' ');

                const tags = (conversation.tags || []).map(t => t.name?.toLowerCase() || '').join(' ');

                // Search in labels
                const labels = Array.from(item.querySelectorAll('.label-name'))
                    .map(l => l.textContent.toLowerCase()).join(' ');

                // Get conversation ID to search in stored data
                const conversationId = item.getAttribute('data-conversation-id');
                const conversation = this.allConversations.find(c => c.id == conversationId);

                // Add email and phone from conversation data
                const email = conversation?.contact?.email?.toLowerCase() || '';
                const phone = conversation?.contact?.phone?.toLowerCase() || '';

                const labels = (conversation.labels || []).map(l => l.name?.toLowerCase() || '').join(' ');

                // Combine all searchable text
                const searchableText = `${name} ${preview} ${channel} ${tags} ${labels} ${email} ${phone}`;

                // Check if matches
                const matches = searchableText.includes(q);

                if (searchableText.includes(q)) {
                    this.searchMatchingIds.push(conversation.id);
                }
            });

            console.log(`✅ Client search: ${this.searchMatchingIds.length} matches across all conversations`);

            // Now update the DOM elements that are currently rendered
            let visibleCount = 0;
            document.querySelectorAll('.conversation-item').forEach(item => {
                const conversationId = parseInt(item.getAttribute('data-conversation-id'));
                const matches = this.searchMatchingIds.includes(conversationId);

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


            console.log(`✅ ${visibleCount} visible in current view`);

            // Save to search history (debounced - only after user stops typing)
            this.addToSearchHistoryDebounced(query, visibleCount);

            // Rank results by relevance
            this.rankSearchResults(query);


            // Update filter counts based on search results
            this.updateFilterCounts();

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


            // Add server-found conversations to searchMatchingIds
            results.forEach(result => {
                if (!this.searchMatchingIds.includes(result.conversation_id)) {
                    this.searchMatchingIds.push(result.conversation_id);
                }
            });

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

                // Update search summary with simple count
                const indicator = document.querySelector('.search-status-indicator');
                if (indicator) {
                    indicator.innerHTML = `
                        <div class="p-2 bg-light border-bottom">
                            <span>
                                <i class="mdi mdi-magnify"></i>
                                <strong>${totalFound}</strong> result${totalFound !== 1 ? 's' : ''} for "${query}"
                            </span>
                        </div>
                    `;
                }
                return; // Don't call updateSearchSummary below
            }

            console.log(`📊 Deep search: ${newMatches} new matches shown, ${notFoundInDOM} not in current filter`);

            // Rank and sort all search results by relevance
            this.rankSearchResults(query);


            // Update filter counts based on search results
            this.updateFilterCounts();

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

            // Add tooltip with message snippets (strip HTML tags)
            if (matchedMessages.length > 0) {
                const snippets = matchedMessages.slice(0, 2).map(msg =>
                    `${msg.sender_name}: ${msg.snippet}`
                ).join('\n');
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
                <div class="p-2 bg-light border-bottom">
                    <span>
                        <i class="mdi mdi-loading mdi-spin"></i>
                        Searching for "${query}"...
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
                <div class="p-2 bg-light border-bottom">
                    <span>
                        <i class="mdi mdi-magnify"></i>
                        <strong>${totalMatches}</strong> result${totalMatches !== 1 ? 's' : ''} for "${query}"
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

            // Clear query and matching IDs
            this.currentSearchQuery = '';
            this.searchMatchingIds = [];

            // Update filter counts to show full counts
            this.updateFilterCounts();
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

            this.searchMatchingIds = [];

            // Clear all timeouts
            clearTimeout(this.searchTimeout);
            clearTimeout(this.deepSearchTimeout);

            clearTimeout(this.searchHistoryTimeout);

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

        /**
         * Strip HTML tags from text to show plain text only
         */
        stripHtmlTags(html) {
            if (!html) return '';
            const temp = document.createElement('div');
            temp.innerHTML = html;
            return temp.textContent || temp.innerText || '';
        }

        /**
         * Render attachments for a message - WhatsApp style
         */
        renderAttachments(attachments) {
            // 🔍 DIAGNOSTIC: Log attachment rendering
            console.log('🖼️ DIAGNOSTIC: renderAttachments() called');
            console.log('🖼️ DIAGNOSTIC: Attachments input:', attachments);
            console.log('🖼️ DIAGNOSTIC: Attachments count:', attachments ? attachments.length : 0);

            if (!attachments || attachments.length === 0) {
                console.log('⚠️ DIAGNOSTIC: No attachments to render');
                return '';
            }

            // First pass: collect all images for gallery
            const imageGallery = [];
            attachments.forEach(attachment => {
                try {
                    const isImage = attachment.is_image ||
                                   attachment.file_type === 'image' ||
                                   (attachment.mime_type && attachment.mime_type.startsWith('image/')) ||
                                   /\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i.test(attachment.filename || '');

                    if (isImage) {
                        const imageUrl = attachment.preview_url || attachment.download_url || attachment.url;
                        if (imageUrl && imageUrl !== 'null' && imageUrl !== 'undefined') {
                            imageGallery.push({
                                src: imageUrl,
                                filename: attachment.filename || 'Image'
                            });
                        }
                    }
                } catch (error) {
                    console.error('❌ Error processing image for gallery:', error, attachment);
                }
            });

            const galleryJson = JSON.stringify(imageGallery).replace(/'/g, "\\'");
            let html = '<div class="message-attachments">';

            attachments.forEach(attachment => {
                try {
                    console.log('🖼️ DIAGNOSTIC: Processing attachment:', attachment);

                    // Check if it's a video
                    const isVideo = attachment.is_video ||
                                   attachment.file_type === 'video' ||
                                   (attachment.mime_type && attachment.mime_type.startsWith('video/')) ||
                                   /\.(mp4|mov|avi|wmv|flv|mkv|webm)$/i.test(attachment.filename || '');

                    // Check if it's an image
                    const isImage = attachment.is_image ||
                                   attachment.file_type === 'image' ||
                                   (attachment.mime_type && attachment.mime_type.startsWith('image/')) ||
                                   /\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i.test(attachment.filename || '');

                if (isVideo) {
                    // Video attachment - show video player with controls
                    const videoUrl = attachment.download_url || attachment.preview_url || attachment.url;

                    if (videoUrl && videoUrl !== 'null' && videoUrl !== 'undefined') {
                        html += `
                            <div class="attachment-item attachment-video">
                                <div class="attachment-link">
                                    <video class="attachment-video-player" controls preload="metadata">
                                        <source src="${videoUrl}" type="${attachment.mime_type || 'video/mp4'}">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                            </div>
                        `;
                    } else {
                        // No valid video URL - show as file attachment
                        console.warn('⚠️ No valid video URL found for:', attachment.filename);
                        const downloadUrl = attachment.download_url || '#';
                        const filename = attachment.filename || 'Video';
                        const fileSize = attachment.file_size_formatted || 'Unknown size';
                        html += `
                            <div class="attachment-item attachment-file">
                                <div class="attachment-link" onclick="window.open('${downloadUrl}', '_blank')">
                                    <div class="attachment-icon-wrapper">
                                        <i class="mdi mdi-video attachment-icon"></i>
                                    </div>
                                    <div class="attachment-file-info">
                                        <div class="attachment-file-name">${filename}</div>
                                        <div class="attachment-file-size">${fileSize}</div>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                } else if (isImage) {
                    // Image attachment - show with proper aspect ratio
                    const imageUrl = attachment.preview_url || attachment.download_url || attachment.url;
                    const downloadLink = attachment.download_url || attachment.preview_url || attachment.url;

                    console.log('🖼️ Image attachment URLs:', {
                        preview_url: attachment.preview_url,
                        download_url: attachment.download_url,
                        url: attachment.url,
                        using: imageUrl,
                        filename: attachment.filename
                    });

                    if (imageUrl && imageUrl !== 'null' && imageUrl !== 'undefined') {
                        html += `
                            <div class="attachment-item attachment-image"
                                 data-image-src="${imageUrl}"
                                 data-image-filename="${attachment.filename}">
                                <div class="attachment-link" style="cursor: pointer;"
                                     onclick='openImagePreview("${imageUrl}", "${attachment.filename}", ${galleryJson})'>
                                    <img src="${imageUrl}"
                                         alt="${attachment.filename}"
                                         class="attachment-thumbnail"
                                         loading="lazy"
                                         onerror="handleImageError(this, '${attachment.filename}', '${downloadLink}')">
                                <div class="attachment-overlay">
                                    <i class="mdi mdi-eye"></i>
                                </div>
                                </div>
                            </div>
                        `;
                    } else {
                        // No valid URL - show as file attachment
                        console.warn('⚠️ No valid image URL found for:', attachment.filename);
                        html += `
                            <div class="attachment-item attachment-file">
                                <div class="attachment-link">
                                    <div class="attachment-icon-wrapper">
                                        <i class="mdi mdi-image-broken attachment-icon"></i>
                                    </div>
                            <div class="attachment-info">
                                <span class="attachment-name" title="${attachment.filename}">${attachment.filename}</span>
                                        <span class="attachment-size">Image URL missing</span>
                                    </div>
                            </div>
                        </div>
                    `;
                    }
                } else {
                    // File attachment (PDF, DOC, XLS, etc.) - show with appropriate icon
                    const fileExt = attachment.filename.split('.').pop().toLowerCase();
                    let icon = 'file-document-outline';
                    let iconClass = '';

                    // Determine icon based on file type
                    switch(fileExt) {
                        case 'pdf':
                            icon = 'file-pdf-box';
                            iconClass = 'pdf';
                            break;
                        case 'doc':
                        case 'docx':
                            icon = 'file-word-box';
                            iconClass = 'doc';
                            break;
                        case 'xls':
                        case 'xlsx':
                            icon = 'file-excel-box';
                            iconClass = 'xls';
                            break;
                        case 'ppt':
                        case 'pptx':
                            icon = 'file-powerpoint-box';
                            iconClass = 'ppt';
                            break;
                        case 'zip':
                        case 'rar':
                        case '7z':
                            icon = 'folder-zip';
                            break;
                        case 'txt':
                            icon = 'file-document';
                            break;
                        case 'csv':
                            icon = 'file-delimited';
                            break;
                        default:
                            icon = 'file-document-outline';
                    }

                    // Truncate long filenames but show full name in title
                    const displayName = attachment.filename.length > 35
                        ? attachment.filename.substring(0, 32) + '...'
                        : attachment.filename;

                    const downloadUrl = attachment.download_url || attachment.preview_url || attachment.url || '#';

                    html += `
                        <div class="attachment-item attachment-file">
                            <a href="${downloadUrl}" target="_blank" class="attachment-link" download>
                                <div class="attachment-icon-wrapper">
                                    <i class="mdi mdi-${icon} attachment-icon ${iconClass}"></i>
                                </div>
                                <div class="attachment-info">
                                    <span class="attachment-name" title="${attachment.filename}">${displayName}</span>
                                    <span class="attachment-size">${attachment.file_size_formatted || this.formatFileSize(attachment.file_size)}</span>
                                </div>
                                <i class="mdi mdi-download attachment-download-icon"></i>
                            </a>
                        </div>
                    `;
                }
                } catch (error) {
                    console.error('❌ Error rendering attachment:', error, attachment);
                    // Continue with next attachment - don't break the entire message list
                }
            });

            html += '</div>';

            // 🔍 DIAGNOSTIC: Log generated HTML
            console.log('🖼️ DIAGNOSTIC: Generated attachments HTML length:', html.length);
            console.log('🖼️ DIAGNOSTIC: Generated HTML preview:', html.substring(0, 200));

            return html;
        }

        /**
         * Format file size in human-readable format
         */
        formatFileSize(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
        }

        getMessageStatusIcon(status, errorDetails = null) {
            if (!status) return '';

            const statusIcons = {
                'sent': '<i class="mdi mdi-check message-status-icon" title="Sent"></i>',
                'delivered': '<i class="mdi mdi-check-all message-status-icon" title="Delivered"></i>',
                'read': '<i class="mdi mdi-check-all message-status-icon message-status-read" title="Read"></i>',
                'failed': this.getFailedMessageIcon(errorDetails),
                'pending': '<i class="mdi mdi-clock-outline message-status-icon message-status-pending" title="Pending"></i>'
            };

            return statusIcons[status.toLowerCase()] || '';
        }

        getFailedMessageIcon(errorDetails) {
            let tooltip = 'Failed to deliver';

            if (errorDetails) {
                // Extract error message
                if (errorDetails.error_message) {
                    tooltip = errorDetails.error_message;
                } else if (errorDetails.external_error) {
                    tooltip = typeof errorDetails.external_error === 'string'
                        ? errorDetails.external_error
                        : JSON.stringify(errorDetails.external_error);
                } else if (errorDetails.message) {
                    tooltip = errorDetails.message;
                }

                // Escape HTML for tooltip
                tooltip = tooltip.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            }

            return `<i class="mdi mdi-close-circle message-status-icon message-status-failed"
                       title="${tooltip}"
                       style="cursor: help;"
                       onclick="window.showErrorDetails(${JSON.stringify(errorDetails).replace(/"/g, '&quot;')})"></i>`;
        }

        addMessageToUI(message) {
            if (!this.activeConversation || this.activeConversation != message.conversation_id) return;
            const container = document.getElementById('messagesContainer');

            // Prevent duplicate messages - check if message already exists
            const existingMessage = container.querySelector(`[data-message-id="${message.id}"]`);
            if (existingMessage) {
                console.log('Message already exists in UI, skipping duplicate:', message.id);
                return;
            }

            // ✅ DEBUG: Log the message content in detail
            console.log('📨 addMessageToUI called:', {
                message_id: message.id,
                content_preview: message.content?.substring(0, 100),
                content_raw: message.content,
                has_formatting: message.has_formatting,
                has_html_tags: /<\/?[a-z][\s\S]*>/i.test(message.content || ''),
                status: message.status
            });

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

            // Parse formatted text (HTML from Quill or backend)
            // Use formatted_content (HTML) if available, otherwise use content (markdown)
            const contentToDisplay = message.formatted_content || message.content;
            const messageContent = parseFormattedText(contentToDisplay, message.has_formatting || false);

            // Render attachments if present
            // ✅ FIX: Check BOTH keys for compatibility (attachments OR uploaded_attachments)
            let attachmentsHtml = '';
            const attachments = message.attachments || message.uploaded_attachments || [];

            console.log('📎 DIAGNOSTIC (addMessageToUI): Checking for attachments...');
            console.log('📎 DIAGNOSTIC (addMessageToUI): message.attachments:', message.attachments);
            console.log('📎 DIAGNOSTIC (addMessageToUI): message.uploaded_attachments:', message.uploaded_attachments);
            console.log('📎 DIAGNOSTIC (addMessageToUI): Using attachments array:', attachments);

            if (attachments && attachments.length > 0) {
                console.log('📎 DIAGNOSTIC (addMessageToUI): Calling renderAttachments()...');
                attachmentsHtml = this.renderAttachments(attachments);
                console.log('📎 DIAGNOSTIC (addMessageToUI): attachmentsHtml length:', attachmentsHtml.length);
            } else {
                console.log('⚠️ DIAGNOSTIC (addMessageToUI): No attachments found in either key');
            }

            html += `
                <div class="message-item ${message.message_type}" data-message-id="${message.id}">
                    <div class="message-avatar">${this.getInitials(message.sender.name)}</div>
                    <div class="message-content">
                        <div class="message-bubble">
                            ${attachmentsHtml}
                            ${messageContent ? `<div class="message-text">${messageContent}</div>` : ''}
                            <div class="message-time">
                                ${this.formatTime(message.created_at)}
                                ${message.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus, message.error_details) : ''}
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


// Global variables for attachments and formatting
let selectedFiles = []; // Array to hold multiple files (max 5)
let suppressAttachmentPersistence = false;
const MAX_ATTACHMENTS = 5;
const ALLOWED_MIME_TYPES = [
    'image/jpg',
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif',
    'application/pdf',
    'video/mp4',
    'video/webm',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain'
];
const MAX_FILE_SIZE = 20 * 1024 * 1024; // 5MB per file (maximum allowed)
let isFormattingToolbarVisible = false;

function persistAttachmentDraftIfAllowed() {
    if (suppressAttachmentPersistence) return;
    const app = window.conversationChat;
    if (app && typeof app.persistAttachmentDraftSnapshot === 'function') {
        app.persistAttachmentDraftSnapshot(Array.from(selectedFiles));
    }
}

function calculateSerializedAttachmentSize(serializedPayload) {
    try {
        return JSON.stringify(serializedPayload || []).length;
    } catch (error) {
        console.error('Error calculating attachment payload size:', error);
        return Number.MAX_SAFE_INTEGER;
    }
}

function serializeFilesForStorage(files = []) {
    const tasks = Array.from(files).map(file => {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => {
                resolve({
                    name: file.name,
                    type: file.type,
                    size: file.size,
                    lastModified: file.lastModified || Date.now(),
                    dataUrl: reader.result
                });
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    });

    return Promise.all(tasks);
}

async function deserializeFilesFromStorage(serializedList = []) {
    const restoredFiles = [];

    for (const item of serializedList) {
        if (!item || !item.dataUrl) continue;
        restoredFiles.push(dataUrlToFile(item));
    }

    return restoredFiles;
}

function dataUrlToFile(serialized) {
    const { dataUrl, name, type, lastModified } = serialized;
    const parts = dataUrl.split(',');
    if (parts.length < 2) {
        return new File([], name || 'attachment', { type: type || 'application/octet-stream' });
    }

    const mime = type || parts[0].match(/:(.*?);/)[1] || 'application/octet-stream';
    const binary = atob(parts[1]);
    const len = binary.length;
    const buffer = new Uint8Array(len);

    for (let i = 0; i < len; i++) {
        buffer[i] = binary.charCodeAt(i);
    }

    return new File([buffer], name || 'attachment', { type: mime, lastModified: lastModified || Date.now() });
}
let activeFormats = new Set(); // Track active formatting
let liveFormattingMode = null; // Current active live formatting mode (bold, italic, underline, or null)
let formatStartPosition = null; // Position where formatting started
let quillEditor = null; // Quill rich text editor instance

// Toggle formatting toolbar
function toggleFormattingToolbar() {
    const toolbar = document.getElementById('formattingToolbar');
    const toggleBtn = document.querySelector('.format-toggle-btn');

    isFormattingToolbarVisible = !isFormattingToolbarVisible;

    if (isFormattingToolbarVisible) {
        toolbar.style.display = 'flex';
        toggleBtn.classList.add('active');
    } else {
        toolbar.style.display = 'none';
        toggleBtn.classList.remove('active');
    }
}

// Handle file selection
function handleFileSelect(event) {
    const files = Array.from(event.target.files);
    if (!files.length) return;

    // Check if adding these files would exceed max limit
    const totalFiles = selectedFiles.length + files.length;
    if (totalFiles > MAX_ATTACHMENTS) {
        alert(`Maximum ${MAX_ATTACHMENTS} attachments allowed. You can select ${MAX_ATTACHMENTS - selectedFiles.length} more file(s).`);
        event.target.value = ''; // Reset input
        return;
    }

    // Validate each file
    const validFiles = [];
    const errors = [];

    for (const file of files) {
        // Validate file size (max 5 MB)
        if (file.size > MAX_FILE_SIZE) {
            const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
            errors.push(`${file.name}: File size (${fileSizeMB} MB) exceeds maximum limit of 5 MB`);
            continue;
        }

        // Validate file type
        if (!ALLOWED_MIME_TYPES.includes(file.type)) {
            errors.push(`${file.name}: Only images (JPG, PNG, WEBP, GIF ,MP4, WEBM, DOCX, XLSX, PPTX) and PDF files are allowed`);
            continue;
        }

        validFiles.push(file);
    }

    // Show errors if any
    if (errors.length > 0) {
        alert('Some files were not added:\n\n' + errors.join('\n'));
    }

    // Add valid files to selection
    if (validFiles.length > 0) {
        selectedFiles.push(...validFiles);
        showAllFilePreviews();
        persistAttachmentDraftIfAllowed();
    }

    // Reset file input
    event.target.value = '';

    console.log('📎 Selected files:', selectedFiles.length, '/', MAX_ATTACHMENTS);
}

// Show all file previews
function showAllFilePreviews() {
    const previewArea = document.getElementById('attachmentPreviewArea');

    if (selectedFiles.length === 0) {
        previewArea.style.display = 'none';
        return;
    }

    // Clear existing content
    previewArea.innerHTML = '';

    // Create preview grid
    const previewGrid = document.createElement('div');
    previewGrid.style.cssText = `
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 12px;
        padding: 12px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 8px;
    `;

    selectedFiles.forEach((file, index) => {
        const previewCard = createFilePreviewCard(file, index);
        previewGrid.appendChild(previewCard);
    });

    previewArea.appendChild(previewGrid);
    previewArea.style.display = 'block';

    console.log('📎 Showing previews for', selectedFiles.length, 'file(s)');
}

// Create a preview card for a single file
function createFilePreviewCard(file, index) {
    const card = document.createElement('div');
    card.className = 'file-preview-card';
    card.style.cssText = `
        position: relative;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.2s;
    `;

    // Thumbnail container
    const thumbnail = document.createElement('div');
    thumbnail.style.cssText = `
        width: 100%;
        height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8f9fa;
        overflow: hidden;
    `;

    // Show preview based on file type
    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            thumbnail.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;" alt="Preview">`;
        };
        reader.readAsDataURL(file);
    } else {
        // PDF icon
        const icon = getFileIcon(file.type, file.name);
        thumbnail.innerHTML = `
            <div style="text-align: center;">
                <i class="mdi mdi-${icon}" style="font-size: 48px; color: #6c757d;"></i>
            </div>
        `;
    }

    // File info
    const info = document.createElement('div');
    info.style.cssText = `
        padding: 8px;
        font-size: 11px;
    `;
    info.innerHTML = `
        <div style="font-weight: 600; color: #212529; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${file.name}">
            ${file.name}
        </div>
        <div style="color: #6c757d; margin-top: 2px;">
            ${formatFileSize(file.size)}
        </div>
    `;

    // Remove button
    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.innerHTML = '<i class="mdi mdi-close"></i>';
    removeBtn.style.cssText = `
        position: absolute;
        top: 4px;
        right: 4px;
        width: 24px;
        height: 24px;
        border: none;
        background: rgba(220, 53, 69, 0.9);
        color: white;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: all 0.2s;
        z-index: 10;
    `;
    removeBtn.onmouseover = () => {
        removeBtn.style.background = 'rgba(220, 53, 69, 1)';
        removeBtn.style.transform = 'scale(1.1)';
    };
    removeBtn.onmouseout = () => {
        removeBtn.style.background = 'rgba(220, 53, 69, 0.9)';
        removeBtn.style.transform = 'scale(1)';
    };
    removeBtn.onclick = () => removeAttachment(index);

    card.appendChild(thumbnail);
    card.appendChild(info);
    card.appendChild(removeBtn);

    return card;
}

// Remove attachment by index
function removeAttachment(index) {
    if (index !== undefined && index >= 0 && index < selectedFiles.length) {
        // Remove specific file
        const fileName = selectedFiles[index].name;
        selectedFiles.splice(index, 1);
        console.log('🗑️ Removed:', fileName);
    } else {
        // Remove all files
        selectedFiles = [];
        console.log('🗑️ Removed all files');
    }

    // Update preview
    showAllFilePreviews();
    persistAttachmentDraftIfAllowed();

    // Reset file input
    document.getElementById('fileInput').value = '';
}

// Get appropriate icon for file type
function getFileIcon(mimeType, filename) {
    const ext = filename.split('.').pop().toLowerCase();

    // Check by MIME type first
    if (mimeType.includes('pdf')) return 'file-pdf-box';
    if (mimeType.includes('word') || mimeType.includes('document')) return 'file-word-box';
    if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return 'file-excel-box';
    if (mimeType.includes('powerpoint') || mimeType.includes('presentation')) return 'file-powerpoint-box';
    if (mimeType.includes('audio')) return 'file-music-outline';
    if (mimeType.includes('zip') || mimeType.includes('rar') || mimeType.includes('compressed')) return 'folder-zip-outline';
    if (mimeType.includes('text')) return 'file-document-outline';

    // Check by extension
    if (['pdf'].includes(ext)) return 'file-pdf-box';
    if (['doc', 'docx'].includes(ext)) return 'file-word-box';
    if (['xls', 'xlsx'].includes(ext)) return 'file-excel-box';
    if (['ppt', 'pptx'].includes(ext)) return 'file-powerpoint-box';
    if (['mp3', 'wav', 'ogg', 'flac'].includes(ext)) return 'file-music-outline';
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return 'folder-zip-outline';
    if (['txt', 'log'].includes(ext)) return 'file-document-outline';

    // Default
    return 'file-outline';
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';

    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
}

// ============================================
// TEXT FORMATTING FUNCTIONS
// ============================================

// Initialize Quill Rich Text Editor
const MAX_CHARACTER_LIMIT = 2000;
let hasShownLimitWarning = false;

function initializeQuillEditor() {
    if (!quillEditor) {
        quillEditor = new Quill('#messageInput', {
            theme: 'snow',
            placeholder: 'Type a message...',
            modules: {
                toolbar: false, // We use custom toolbar
                keyboard: {
                    bindings: {
                        // Custom keyboard bindings
                        enter: {
                            key: 13,
                            handler: function(range, context) {
                                // Shift+Enter for new line, Enter to send
                                if (context.event.shiftKey) {
                                    return true; // Allow new line
                                } else {
                                    // Send message
                                    if (window.conversationChat) {
                                        window.conversationChat.sendMessage();
                                    }
                                    return false;
                                }
                            }
                        }
                    }
                }
            }
        });

        // Listen to text changes for draft saving, typing indicator, and character limit
        quillEditor.on('text-change', function(delta, oldDelta, source) {
            // Update character counter
            updateCharacterCounter();

            if (source === 'user') {
                // Check character limit
                const text = quillEditor.getText().trim(); // Trim to remove Quill's trailing newline
                const charCount = text.length;

                // If over limit, truncate and show notification
                if (charCount > MAX_CHARACTER_LIMIT) {
                    // Prevent further input by removing the excess text
                    const excess = charCount - MAX_CHARACTER_LIMIT;
                    quillEditor.deleteText(MAX_CHARACTER_LIMIT, excess);

                    // Show notification only once per typing session
                    if (!hasShownLimitWarning) {
                        showCharacterLimitNotification();
                        hasShownLimitWarning = true;

                        // Reset warning flag after 3 seconds
                        setTimeout(() => {
                            hasShownLimitWarning = false;
                        }, 3000);
                    }

                    return;
                }

                if (window.conversationChat) {
                    // Handle typing indicator
                    window.conversationChat.handleTyping(true);

                    // Save draft (or clear it if text is empty)
                    if (window.conversationChat.activeConversation) {
                        window.conversationChat.handleDraftSave();
                    }
                }
            }
        });

        // Listen to selection change (blur event)
        quillEditor.on('selection-change', function(range, oldRange, source) {
            if (!range && window.conversationChat) {
                // Lost focus
                window.conversationChat.handleTyping(false);
            }
        });

        console.log('✅ Quill editor initialized');
    }
}

// Update character counter display
function updateCharacterCounter() {
    if (!quillEditor) return;

    const text = quillEditor.getText().trim(); // Trim to remove Quill's trailing newline
    const charCount = text.length;
    const counterElement = document.getElementById('characterCounter');
    const charCountElement = document.getElementById('charCount');

    if (charCountElement) {
        charCountElement.textContent = charCount;
    }

    // Update counter styling based on character count
    if (counterElement) {
        counterElement.classList.remove('warning', 'danger');

        if (charCount >= MAX_CHARACTER_LIMIT) {
            counterElement.classList.add('danger');
        } else if (charCount >= MAX_CHARACTER_LIMIT * 0.9) { // 90% threshold
            counterElement.classList.add('warning');
        }
    }
}

// Show notification when character limit is reached
function showCharacterLimitNotification() {
    if (window.conversationChat) {
        window.conversationChat.showNotification(
            `Character limit reached! Maximum ${MAX_CHARACTER_LIMIT} characters allowed.`,
            'warning'
        );
    } else {
        // Fallback notification
        alert(`Character limit reached! Maximum ${MAX_CHARACTER_LIMIT} characters allowed.`);
    }
}

// Apply text formatting using Quill API
function applyTextFormatting(format) {
    if (!quillEditor) return;

    const selection = quillEditor.getSelection();
    const btn = document.querySelector(`.format-btn[data-format="${format}"]`);

    // Handle link format - DISABLED
    // if (format === 'link') {
    //     if (!selection || selection.length === 0) {
    //         showTemporaryToast('Please select text to add a link', 'info');
    //         return;
    //     }

    //     const url = prompt('Enter URL:', 'https://');
    //     if (url) {
    //         quillEditor.formatText(selection.index, selection.length, 'link', url);
    //         showTemporaryToast('Link added', 'success');
    //     }
    //     return;
    // }

    // Check if format is already applied
    const currentFormat = quillEditor.getFormat(selection);
    const isActive = currentFormat[format] === true;

    if (selection && selection.length > 0) {
        // Apply/remove formatting to selected text
        quillEditor.formatText(selection.index, selection.length, format, !isActive);

        // Update button state
        if (btn) {
            if (!isActive) {
                btn.classList.add('active');
                setTimeout(() => btn.classList.remove('active'), 300);
            }
        }

        console.log(`✅ ${isActive ? 'Removed' : 'Applied'} ${format} formatting`);
        showTemporaryToast(`${capitalize(format)} ${isActive ? 'removed' : 'applied'}`, 'success');
    } else {
        // Toggle format for next typed text
        quillEditor.format(format, !isActive);

        // Update button state
        if (btn) {
            btn.classList.toggle('active', !isActive);
        }

        showTemporaryToast(`${capitalize(format)} mode ${!isActive ? 'on' : 'off'}`, 'info');
        console.log(`🎨 ${format} mode ${!isActive ? 'activated' : 'deactivated'}`);
    }

    // Focus back to editor
    quillEditor.focus();
}

// Deactivate live formatting mode (for Quill)
function deactivateLiveFormatting() {
    if (!quillEditor) return;

    // Clear all active formats
    quillEditor.format('bold', false);
    quillEditor.format('italic', false);

    // Remove 'active' class from all buttons
    document.querySelectorAll('.format-btn').forEach(btn => btn.classList.remove('active'));

    liveFormattingMode = null;
    formatStartPosition = null;
}

// Capitalize first letter
function capitalize(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

// Get plain text from Quill
function getQuillText() {
    if (!quillEditor) return '';
    return quillEditor.getText().trim();
}

// Get HTML from Quill
function getQuillHTML() {
    return quillEditor.root.innerHTML.trim();
}

// ══════════════════════════════════════════════════════════════════════
// 🎯 PLATFORM-SPECIFIC CONVERTERS (Production-Ready)
// ══════════════════════════════════════════════════════════════════════

/**
 * Keep HTML as-is for web/email
 */
function toHTML(html) {
    if (!html) return '';
    const temp = document.createElement('div');
    temp.innerHTML = html.trim();
    temp.querySelectorAll('script, iframe, object, embed').forEach(el => el.remove());
    return temp.innerHTML.trim();
}

/**
 * 2️⃣ WHATSAPP BUSINESS FORMATTING
 * Format: *bold*, _italic_
 * ✅ Bold: *text*
 * ✅ Italic: _text_
 * ❌ NO underline, strikethrough, or links
 */
function toWhatsApp(html) {
    if (!html) return '';

    const temp = document.createElement('div');
    temp.innerHTML = html.trim();

    // Bold: *text* - trim all spaces from inside markers
    temp.querySelectorAll('strong, b').forEach(el => {
        const trimmed = el.textContent.trim();
        if (trimmed) {
            const textNode = document.createTextNode(`*${trimmed}*`);
            el.parentNode.replaceChild(textNode, el);
        }
    });

    // Italic: _text_ - trim all spaces from inside markers
    temp.querySelectorAll('em, i').forEach(el => {
        const trimmed = el.textContent.trim();
        if (trimmed) {
            const textNode = document.createTextNode(`_${trimmed}_`);
            el.parentNode.replaceChild(textNode, el);
        }
    });

    return temp.textContent.trim();
}

/**
 * Telegram: Bold *text*, Italic _text_
 * Note: Telegram uses single asterisk for bold and single underscore for italic
 */
function toTelegram(html) {
    if (!html) return '';

    const temp = document.createElement('div');
    temp.innerHTML = html.trim();

    // Bold: *text* - trim all spaces from inside markers
    temp.querySelectorAll('strong, b').forEach(el => {
        const trimmed = el.textContent.trim();
        if (trimmed) {
            const textNode = document.createTextNode(`**${trimmed}**`);
            el.parentNode.replaceChild(textNode, el);
        }
    });

    // Italic: _text_ - trim all spaces from inside markers (single underscore!)
    temp.querySelectorAll('em, i').forEach(el => {
        const trimmed = el.textContent.trim();
        if (trimmed) {
            const textNode = document.createTextNode(`_${trimmed}_`);
            el.parentNode.replaceChild(textNode, el);
        }
    });

    return temp.textContent.trim();
}

/**
 * Plain text - remove all formatting
 */
function toPlainText(html) {
    if (!html) return '';
    const temp = document.createElement('div');
    temp.innerHTML = html.trim();
    return temp.textContent.trim();
}

/**
 * Facebook/Instagram - plain text
 */
function toFacebook(html) {
    return toPlainText(html);
}

/**
 * Convert HTML to channel-specific format
 */
function convertForChannel(channelType, html) {
    if (!html) return '';

    const channel = String(channelType || '').toLowerCase().trim();

    if (channel.includes('whatsapp') || channel === 'api') {
        return toWhatsApp(html);
    }

    if (channel.includes('telegram')) {
        return toTelegram(html);
    }

    if (channel.includes('facebook') || channel.includes('instagram') ||
        channel.includes('sms') || channel.includes('twitter') || channel.includes('line')) {
        return toPlainText(html);
    }

    return toHTML(html);
}
function setQuillContent(html) {
    if (!quillEditor) return;
    if (html) {
        // ✅ CORRECT: Use Quill's clipboard API for proper formatting
        quillEditor.clipboard.dangerouslyPasteHTML(html);
    } else {
        quillEditor.setText('');
    }
    updateCharacterCounter(); // Update character counter after setting content
}

// Clear Quill editor
function clearQuillEditor() {
    if (!quillEditor) return;
    quillEditor.setText('');
    updateCharacterCounter(); // Reset character counter to 0
}

// Test function for debugging WhatsApp conversion

// Show emoji picker (simple version)
function showEmojiPicker() {
    const input = document.getElementById('messageInput');
    const emojis = ['😀', '😃', '😄', '😁', '😆', '😅', '🤣', '😂', '🙂', '🙃', '😉', '😊', '😇',
                    '🥰', '😍', '🤩', '😘', '😗', '☺️', '😚', '😙', '🥲', '😋', '😛', '😜', '🤪',
                    '😝', '🤑', '🤗', '🤭', '🤫', '🤔', '🤐', '🤨', '😐', '😑', '😶', '😏', '😒',
                    '🙄', '😬', '😮', '😲', '😵', '😳', '🥺', '😢', '😭', '😤', '😠', '😡', '🤬',
                    '👍', '👎', '👏', '🙏', '💪', '🎉', '🎊', '❤️', '💕', '💯', '🔥', '✨', '⭐'];

    // Create emoji picker popup
    const picker = document.createElement('div');
    picker.style.cssText = `
        position: fixed;
        bottom: 80px;
        right: 20px;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 12px;
        padding: 15px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        max-width: 300px;
        display: grid;
        grid-template-columns: repeat(8, 1fr);
        gap: 8px;
    `;

    emojis.forEach(emoji => {
        const emojiBtn = document.createElement('button');
        emojiBtn.textContent = emoji;
        emojiBtn.style.cssText = `
            font-size: 24px;
            border: none;
            background: transparent;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: all 0.2s;
        `;
        emojiBtn.onmouseover = () => emojiBtn.style.background = '#f0f0f0';
        emojiBtn.onmouseout = () => emojiBtn.style.background = 'transparent';
        emojiBtn.onclick = () => {
            insertEmoji(emoji);
            document.body.removeChild(picker);
        };
        picker.appendChild(emojiBtn);
    });

    // Add close button
    const closeBtn = document.createElement('button');
    closeBtn.innerHTML = '✖';
    closeBtn.style.cssText = `
        position: absolute;
        top: 5px;
        right: 5px;
        border: none;
        background: #dc3545;
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        cursor: pointer;
        font-size: 12px;
    `;
    closeBtn.onclick = () => document.body.removeChild(picker);
    picker.appendChild(closeBtn);

    document.body.appendChild(picker);

    // Close on outside click
    setTimeout(() => {
        document.addEventListener('click', function closePickerOnClick(e) {
            if (!picker.contains(e.target) && e.target.getAttribute('data-format') !== 'emoji') {
                if (document.body.contains(picker)) {
                    document.body.removeChild(picker);
                }
                document.removeEventListener('click', closePickerOnClick);
            }
        }, 100);
    }, 100);
}

// Insert emoji at cursor position
function insertEmoji(emoji) {
    const input = document.getElementById('messageInput');
    const start = input.selectionStart;
    const end = input.selectionEnd;

    const beforeText = input.value.substring(0, start);
    const afterText = input.value.substring(end);
    input.value = beforeText + emoji + afterText;

    // Set cursor position after emoji
    const newPosition = start + emoji.length;
    input.focus();
    input.setSelectionRange(newPosition, newPosition);

    // Auto-resize textarea
    autoResizeTextarea(input);
}

// Auto-resize textarea
function autoResizeTextarea(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = Math.min(textarea.scrollHeight, 150) + 'px';
}

// Show temporary toast notification
function showTemporaryToast(message, type = 'info') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : '#17a2b8';
    const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'information';

    toast.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        background: ${bgColor};
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10001;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideInRight 0.3s ease;
        font-size: 14px;
    `;

    toast.innerHTML = `<i class="mdi mdi-${icon}" style="font-size: 20px;"></i><span>${message}</span>`;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (document.body.contains(toast)) {
                document.body.removeChild(toast);
            }
        }, 300);
    }, 2000);
}

// Decode HTML entities (e.g., &lt; → <, &gt; → >, &amp; → &)
function decodeHtmlEntities(text) {
    if (!text) return '';
    const textarea = document.createElement('textarea');
    textarea.innerHTML = text;
    return textarea.value;
}

/**
 * Parse formatted text from backend (no frontend formatting logic)
 * Backend SummaryFormatter handles all markdown to HTML conversion
 * This function only decodes and sanitizes for security
 */
function parseFormattedText(text, hasFormatting = false) {
    if (!text) return '';

    // Decode HTML entities (from WebSocket/JSON transport)
    // Backend sends: &lt;strong&gt; which needs to become: <strong>
    text = decodeHtmlEntities(text);

    // Sanitize HTML for security (allows safe tags like <strong>, <em>, <a>)
    // Backend already formatted everything via SummaryFormatter
    return sanitizeHtml(text);
}

// Sanitize HTML to prevent XSS while keeping safe tags
function sanitizeHtml(html) {
    if (!html) return '';

    // Create a temporary div to parse HTML
    const temp = document.createElement('div');
    temp.innerHTML = html;

    // List of allowed tags (safe for display) - ADDED: a (for links)
    const allowedTags = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'a',
        'ul', 'ol', 'li', 'span', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'pre', 'code', 'hr', 'table', 'thead', 'tbody', 'tr', 'td', 'th'
    ];

    // List of allowed attributes - ADDED: href (for links)
    const allowedAttrs = ['title', 'target', 'rel', 'class', 'style', 'href'];

    // Recursively clean the HTML
    function cleanNode(node) {
        // If it's a text node, return as-is
        if (node.nodeType === Node.TEXT_NODE) {
            return node.textContent;
        }

        // If it's an element node
        if (node.nodeType === Node.ELEMENT_NODE) {
            const tagName = node.tagName.toLowerCase();

            // If tag is not allowed, return its text content
            if (!allowedTags.includes(tagName)) {
                return node.textContent;
            }

            // Create a new clean element
            let cleanHtml = `<${tagName}`;

            // Add allowed attributes
            if (node.attributes) {
                for (let attr of node.attributes) {
                    if (allowedAttrs.includes(attr.name.toLowerCase())) {
                        // Special handling for href to prevent javascript: URLs
                        if (attr.name.toLowerCase() === 'href') {
                            const href = attr.value.toLowerCase();
                            if (href.startsWith('javascript:') || href.startsWith('data:')) {
                                continue; // Skip dangerous URLs
                            }
                        }
                        cleanHtml += ` ${attr.name}="${attr.value.replace(/"/g, '&quot;')}"`;
                    }
                }
            }

            // For links, ensure they open in new tab
            if (tagName === 'a') {
                if (!node.hasAttribute('target')) {
                    cleanHtml += ' target="_blank"';
                }
                if (!node.hasAttribute('rel')) {
                    cleanHtml += ' rel="noopener noreferrer"';
                }
            }

            cleanHtml += '>';

            // Process child nodes
            for (let child of node.childNodes) {
                cleanHtml += cleanNode(child);
            }

            // Close tag (except for self-closing tags)
            if (!['br', 'hr', 'img'].includes(tagName)) {
                cleanHtml += `</${tagName}>`;
            }

            return cleanHtml;
        }

        return '';
    }

    // Clean all child nodes
    let cleanedHtml = '';
    for (let child of temp.childNodes) {
        cleanedHtml += cleanNode(child);
    }

    return cleanedHtml;
}

// Initialize Quill and keyboard shortcuts
document.addEventListener('DOMContentLoaded', function() {
    // Fix mobile dropdown menu to always open upward
    const mobileMenuDropdown = document.querySelector('.mobile-only-menu .btn-icon');
    if (mobileMenuDropdown) {
        mobileMenuDropdown.addEventListener('click', function(e) {
            // Force dropdown to open upward on mobile
            const dropdownMenu = this.nextElementSibling;
            if (dropdownMenu && window.innerWidth <= 767.98) {
                setTimeout(() => {
                    const rect = this.getBoundingClientRect();
                    dropdownMenu.style.position = 'fixed';
                    dropdownMenu.style.bottom = (window.innerHeight - rect.top + 8) + 'px';
                    dropdownMenu.style.left = rect.left + 'px';
                    dropdownMenu.style.top = 'auto';
                    dropdownMenu.style.transform = 'none';
                }, 10);
            }
        });
    }

    // Initialize Quill editor
    initializeQuillEditor();

    // Add custom keyboard shortcuts
    if (quillEditor) {
        const editorElement = quillEditor.root;

        editorElement.addEventListener('keydown', function(e) {
            // Handle Enter key to send message (Shift+Enter for new line)
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (window.conversationChat) {
                    window.conversationChat.sendMessage();
                }
                return false;
            }

            // Handle Escape key to deactivate live formatting
            if (e.key === 'Escape') {
                e.preventDefault();
                deactivateLiveFormatting();
                showTemporaryToast('Formatting cleared', 'info');
                return;
            }

            // Handle Ctrl/Cmd + B/I for formatting shortcuts
            if (e.ctrlKey || e.metaKey) {
                let format = null;

                if (e.key === 'b' || e.key === 'B') {
                    e.preventDefault();
                    format = 'bold';
                } else if (e.key === 'i' || e.key === 'I') {
                    e.preventDefault();
                    format = 'italic';
                }

                if (format) {
                    applyTextFormatting(format);
                }
            }
        });
    }

    // Add click handlers to format buttons
    document.querySelectorAll('.format-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const format = this.getAttribute('data-format');
            applyTextFormatting(format);
        });
    });

    // Close formatting toolbar when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.formatting-toolbar') &&
            !e.target.closest('.format-toggle-btn') &&
            !e.target.closest('.ql-editor')) {
            const toolbar = document.getElementById('formattingToolbar');
            const toggleBtn = document.querySelector('.format-toggle-btn');
            if (toolbar && toolbar.style.display === 'flex') {
                toolbar.style.display = 'none';
                toggleBtn.classList.remove('active');
                isFormattingToolbarVisible = false;
            }
        }
    });
});

// Add animation styles for toast
const toastStyles = document.createElement('style');
toastStyles.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
`;
document.head.appendChild(toastStyles);

console.log('✅ Quill Rich Text Editor loaded - WYSIWYG formatting enabled!');

// Global function to handle image loading errors
window.handleImageError = function(imgElement, filename, downloadUrl) {
    console.error('❌ Image failed to load:', filename, downloadUrl);

    // Replace the entire attachment item with a file-style fallback
    const attachmentItem = imgElement.closest('.attachment-item');
    if (attachmentItem) {
        attachmentItem.innerHTML = `
            <a href="${downloadUrl || '#'}" target="_blank" class="attachment-link" ${downloadUrl ? 'download' : ''}>
                <div class="attachment-icon-wrapper">
                    <i class="mdi mdi-image-broken attachment-icon"></i>
                </div>
                <div class="attachment-info">
                    <span class="attachment-name" title="${filename}">${filename}</span>
                    <span class="attachment-size">Click to download</span>
                </div>
                <i class="mdi mdi-download attachment-download-icon"></i>
            </a>
        `;
        attachmentItem.classList.remove('attachment-image');
        attachmentItem.classList.add('attachment-file');
    }
};

// Global function to show error details
window.showErrorDetails = function(errorDetails) {
    if (!errorDetails) {
        Swal.fire({
            icon: 'error',
            title: 'Message Failed',
            text: 'No error details available. Please check WhatsApp Business Manager for more information.',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    let errorMessage = '';
    let errorHtml = '<div style="text-align: left;">';

    // Extract error message
    if (errorDetails.error_message) {
        errorMessage = errorDetails.error_message;
        errorHtml += `<p><strong>Error:</strong> ${errorDetails.error_message}</p>`;
    } else if (errorDetails.external_error) {
        const extError = typeof errorDetails.external_error === 'string'
            ? errorDetails.external_error
            : JSON.stringify(errorDetails.external_error, null, 2);
        errorMessage = extError;
        errorHtml += `<p><strong>Error:</strong> ${extError}</p>`;
    } else if (errorDetails.message) {
        errorMessage = errorDetails.message;
        errorHtml += `<p><strong>Error:</strong> ${errorDetails.message}</p>`;
    }

    // Add error code if available
    if (errorDetails.error_code) {
        errorHtml += `<p><strong>Error Code:</strong> ${errorDetails.error_code}</p>`;
    }

    // Add timestamp
    if (errorDetails.error_timestamp) {
        const timestamp = new Date(errorDetails.error_timestamp).toLocaleString();
        errorHtml += `<p><strong>Time:</strong> ${timestamp}</p>`;
    }

    errorHtml += '</div>';

    // Add helpful suggestions
    errorHtml += '<hr><div style="text-align: left; font-size: 0.9em; color: #666;">';
    errorHtml += '<p><strong>Common reasons for failure:</strong></p>';
    errorHtml += '<ul style="margin-left: 20px;">';
    errorHtml += '<li>Phone number is not registered on WhatsApp</li>';
    errorHtml += '<li>Phone number has blocked your business</li>';
    errorHtml += '<li>Phone number has opted out of messages</li>';
    errorHtml += '<li>Template is not approved for this region</li>';
    errorHtml += '<li>24-hour messaging window has expired</li>';
    errorHtml += '</ul>';
    errorHtml += '<p><small>Check your <a href="https://business.facebook.com/" target="_blank">WhatsApp Business Manager</a> for more details.</small></p>';
    errorHtml += '</div>';

    Swal.fire({
        icon: 'error',
        title: 'Message Delivery Failed',
        html: errorHtml,
        width: '600px',
        confirmButtonColor: '#3085d6',
        confirmButtonText: 'OK'
    });
};

// ============ WHATSAPP TEMPLATE SENDING FUNCTIONALITY ============

var selectedWhatsAppTemplate = null;
var whatsAppTemplateParameters = [];

function openWhatsAppTemplateModal() {
    // Reset state
    selectedWhatsAppTemplate = null;
    whatsAppTemplateParameters = [];

    const conversationId = window.conversationChat?.activeConversation;
    if (!conversationId) {
        Swal.fire({
            icon: 'error',
            title: 'No Conversation Selected',
            text: 'Please select a conversation first.',
            confirmButtonText: 'OK'
        });
        return;
    }

    // Get current conversation details
    const conversation = window.conversationChat?.conversations.find(c => c.id == conversationId);
    if (!conversation) {
        Swal.fire({
            icon: 'error',
            title: 'Conversation Not Found',
            text: 'Unable to load conversation details.',
            confirmButtonText: 'OK'
        });
        return;
    }

    Swal.fire({
        title: '<i class="mdi mdi-file-document-outline text-info"></i> Send WhatsApp Template',
        html: `
            <div class="send-template-modal">
                <!-- Template Selection -->
                <div class="form-group text-start mb-3">
                    <label class="form-label">
                        <span class="badge bg-primary me-2">1</span>
                        Select WhatsApp Template <span class="text-danger">*</span>
                    </label>
                    <select id="whatsappTemplateSelect" class="form-select" onchange="onWhatsAppTemplateChange()">
                        <option value="">-- Loading templates... --</option>
                    </select>
                    <small class="text-muted">Choose an approved WhatsApp template for this channel</small>
                </div>

                <!-- Template Preview -->
                <div id="whatsappTemplatePreviewContainer" class="form-group text-start mb-3" style="display: none;">
                    <label class="form-label">
                        <i class="mdi mdi-eye text-info"></i> Template Preview
                    </label>
                    <div id="whatsappTemplatePreview" class="p-3 bg-light border rounded">
                        <!-- Template body will be shown here -->
                    </div>
                </div>

                <!-- Fill Parameters (if any) -->
                <div id="whatsappParametersContainer" class="form-group text-start mb-3" style="display: none;">
                    <label class="form-label">
                        <span class="badge bg-primary me-2">2</span>
                        Fill Template Parameters <span class="text-danger">*</span>
                    </label>
                    <div id="whatsappParametersInputs">
                        <!-- Dynamic parameter inputs will be added here -->
                    </div>
                    <small class="text-muted">Fill in the values for template variables</small>
                </div>
            </div>
        `,
        width: '700px',
        showCancelButton: true,
        confirmButtonText: '<i class="mdi mdi-send"></i> Send Template',
        cancelButtonText: '<i class="mdi mdi-close"></i> Cancel',
        confirmButtonColor: '#17a2b8',
        cancelButtonColor: '#6c757d',
        showLoaderOnConfirm: true,
        allowOutsideClick: () => !Swal.isLoading(),
        didOpen: () => {
            loadWhatsAppTemplatesForConversation(conversation);
        },
        preConfirm: () => {
            return sendWhatsAppTemplateToConversation(conversationId);
        }
    }).then((result) => {
        if (result.isConfirmed && result.value && result.value.success) {
            Swal.fire({
                icon: 'success',
                title: 'Template Sent!',
                text: 'WhatsApp template has been sent successfully.',
                showConfirmButton: false,
                timer: 2000,
                toast: true,
                position: 'top-end'
            });

            // Refresh messages
            if (window.conversationChat) {
                window.conversationChat.loadMessages(conversationId);
            }
        }
    });
}

function loadWhatsAppTemplatesForConversation(conversation) {
    const templateSelect = document.getElementById('whatsappTemplateSelect');

    // Get channel_id from root level or nested channel object
    const channelId = conversation.channel_id || conversation.channel?.id;

    console.log('📋 Loading templates for conversation:', {
        conversation_id: conversation.id,
        channel_id: channelId,
        channel_object: conversation.channel
    });

    if (!channelId) {
        console.error('❌ No channel_id found in conversation object');
        templateSelect.innerHTML = '<option value="">-- No channel associated --</option>';
        return;
    }

    fetch(`/crm/channels/${channelId}/whatsapp-templates`)
        .then(response => response.json())
        .then(data => {
            templateSelect.innerHTML = '<option value="">-- Select Template --</option>';

            if (data.success && data.templates && data.templates.length > 0) {
                data.templates.forEach(template => {
                    const option = document.createElement('option');
                    option.value = template.id;
                    option.textContent = `${template.name} (${template.category})`;
                    option.dataset.templateData = JSON.stringify(template);
                    templateSelect.appendChild(option);
                });
            } else {
                templateSelect.innerHTML = '<option value="">-- No approved templates available --</option>';
                Swal.showValidationMessage('No approved templates found for this channel');
            }
        })
        .catch(error => {
            console.error('Error loading templates:', error);
            templateSelect.innerHTML = '<option value="">-- Error loading templates --</option>';
            Swal.showValidationMessage('Failed to load WhatsApp templates');
        });
}

function onWhatsAppTemplateChange() {
    const templateSelect = document.getElementById('whatsappTemplateSelect');
    const selectedOption = templateSelect.options[templateSelect.selectedIndex];
    const templateId = templateSelect.value;

    const templatePreviewContainer = document.getElementById('whatsappTemplatePreviewContainer');
    const templatePreview = document.getElementById('whatsappTemplatePreview');
    const parametersContainer = document.getElementById('whatsappParametersContainer');
    const parametersInputs = document.getElementById('whatsappParametersInputs');

    if (!templateId) {
        templatePreviewContainer.style.display = 'none';
        parametersContainer.style.display = 'none';
        selectedWhatsAppTemplate = null;
        return;
    }

    // Parse template data
    selectedWhatsAppTemplate = JSON.parse(selectedOption.dataset.templateData);

    // Show template preview
    templatePreview.innerHTML = `
        <div class="mb-2">
            <strong>Template:</strong> ${selectedWhatsAppTemplate.name}
        </div>
        <div class="mb-2">
            <strong>Category:</strong> <span class="badge bg-info">${selectedWhatsAppTemplate.category}</span>
        </div>
        <div class="mb-2">
            <strong>Language:</strong> ${selectedWhatsAppTemplate.language}
        </div>
        <div class="mt-3">
            <strong>Message:</strong>
            <div class="mt-2 p-2 bg-white border rounded" style="white-space: pre-wrap;">${selectedWhatsAppTemplate.body_text}</div>
        </div>
    `;
    templatePreviewContainer.style.display = 'block';

    // Check if template has parameters
    if (selectedWhatsAppTemplate.parameters && selectedWhatsAppTemplate.parameters.length > 0) {
        // Generate parameter inputs
        parametersInputs.innerHTML = '';
        whatsAppTemplateParameters = [];

        selectedWhatsAppTemplate.parameters.forEach((param, index) => {
            const inputGroup = document.createElement('div');
            inputGroup.className = 'mb-3';
            inputGroup.innerHTML = `
                <label class="form-label">Parameter \{\{${param}\}\} <span class="text-danger">*</span></label>
                <input type="text" id="whatsapp_param_${index}" class="form-control" placeholder="Enter value for \{\{${param}\}\}" required>
                <small class="text-muted">This will replace \{\{${param}\}\} in the template</small>
            `;
            parametersInputs.appendChild(inputGroup);
            whatsAppTemplateParameters.push(param);
        });

        parametersContainer.style.display = 'block';
    } else {
        parametersContainer.style.display = 'none';
        whatsAppTemplateParameters = [];
    }
}

async function sendWhatsAppTemplateToConversation(conversationId) {
    const templateId = document.getElementById('whatsappTemplateSelect').value;

    // Validation
    if (!templateId) {
        Swal.showValidationMessage('Please select a WhatsApp template');
        return false;
    }

    // Collect parameter values
    const templateParams = {};
    if (whatsAppTemplateParameters && whatsAppTemplateParameters.length > 0) {
        for (let i = 0; i < whatsAppTemplateParameters.length; i++) {
            const paramInput = document.getElementById(`whatsapp_param_${i}`);
            const paramValue = paramInput ? paramInput.value.trim() : '';

            if (!paramValue) {
                Swal.showValidationMessage(`Please fill in parameter \{\{${whatsAppTemplateParameters[i]}\}\}`);
                return false;
            }

            templateParams[i] = paramValue;
        }
    }

    // Prepare form data
    const formData = new FormData();
    formData.append('template_id', templateId);

    // Add template parameters
    for (const [key, value] of Object.entries(templateParams)) {
        formData.append(`template_params[${key}]`, value);
    }

    try {
        console.log('Sending WhatsApp template to conversation...', {
            conversationId,
            templateId,
            templateName: selectedWhatsAppTemplate?.name,
            paramsCount: Object.keys(templateParams).length
        });

        const response = await fetch(`/conversations/api/conversation/${conversationId}/send-template`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: formData
        });

        console.log('Response status:', response.status);

        const data = await response.json();
        console.log('Response data:', data);

        if (!response.ok || !data.success) {
            throw new Error(data.message || data.error || 'Failed to send template');
        }

        return data;

    } catch (error) {
        console.error('Error sending template:', error);
        Swal.showValidationMessage(error.message || 'Failed to send template. Please try again.');
        return false;
    }
}

// Update 24-hour window notification based on conversation
function update24HourWindowNotification(conversation) {
    const notification = document.getElementById('whatsappWindowNotification');
    const statusText = document.getElementById('windowStatusText');
    const sendTemplateBtn = document.getElementById('sendTemplateBtn');

    console.log('🔔 Updating 24-hour notification', {
        conversation: conversation,
        channel_type: conversation?.channel_type,
        channel_object: conversation?.channel,
        last_activity_at: conversation?.last_activity_at,
        last_incoming_message_at: conversation?.last_incoming_message_at
    });

    if (!notification || !statusText || !sendTemplateBtn) {
        console.error('❌ Notification elements not found in DOM');
        return;
    }

    if (!conversation) {
        console.log('⚠️ No conversation provided');
        notification.style.display = 'none';
        return;
    }

    // Check if it's a WhatsApp conversation (case-insensitive)
    // Channel type can be at root level (channel_type) or nested (channel.type)
    const channelType = (conversation.channel_type || conversation.channel?.type || '').toLowerCase();
    const isWhatsApp = channelType === 'whatsapp' || channelType.includes('whatsapp');

    console.log('📱 Channel check:', { channelType, isWhatsApp });

    if (!isWhatsApp) {
        console.log('⚠️ Not a WhatsApp conversation, hiding notification');
        notification.style.display = 'none';
        return;
    }

    // Check WhatsApp 24-hour window based on LAST INCOMING MESSAGE from customer
    // This is the correct way per WhatsApp Business API rules
    const lastIncomingMessageTime = conversation.last_incoming_message_at;
    const lastIncomingMessageAt = lastIncomingMessageTime ? new Date(lastIncomingMessageTime) : null;
    const now = new Date();
    const hoursSinceLastCustomerMessage = lastIncomingMessageAt ? (now - lastIncomingMessageAt) / (1000 * 60 * 60) : 999;

    console.log('⏰ WhatsApp 24-hour window check:', {
        lastIncomingMessageAt: lastIncomingMessageAt,
        hoursSinceLastCustomerMessage: hoursSinceLastCustomerMessage,
        isExpired: hoursSinceLastCustomerMessage >= 24,
        note: 'Calculated from last INCOMING message only (customer message)'
    });

    // Only show notification if 24-hour window is expired (based on last customer message)
    if (hoursSinceLastCustomerMessage >= 24) {
        // Outside 24-hour window - show notification
        notification.style.display = 'flex';
        notification.className = 'whatsapp-window-notification expired';
        const hoursExpired = Math.floor(hoursSinceLastCustomerMessage - 24);
        statusText.innerHTML = `<strong>24-Hour Window Expired:</strong> You can only send approved WhatsApp templates until the customer replies.`;
        sendTemplateBtn.style.display = 'inline-block';
        console.log('🔴 Outside 24-hour window - showing notification and Send Template button');
    } else {
        // Within 24-hour window - hide notification
        notification.style.display = 'none';
        const hoursRemaining = Math.ceil(24 - hoursSinceLastCustomerMessage);
        console.log(`✅ Within 24-hour window - hiding notification (${hoursRemaining}h remaining)`);
    }
}
// ============================================
// Image Preview Modal Functionality
// ============================================

let currentImageIndex = 0;
let imageGallery = [];

// Open image preview modal
window.openImagePreview = function(imageSrc, filename, allImages = []) {
    const modal = document.getElementById('imagePreviewModal');
    const previewImage = document.getElementById('previewImage');
    const filenameDisplay = document.getElementById('imagePreviewFilename');
    const downloadBtn = document.getElementById('downloadImageBtn');
    const prevBtn = document.getElementById('prevImageBtn');
    const nextBtn = document.getElementById('nextImageBtn');
    const counter = document.getElementById('imageCounter');

    // Set image gallery
    imageGallery = allImages.length > 0 ? allImages : [{ src: imageSrc, filename: filename }];
    currentImageIndex = allImages.findIndex(img => img.src === imageSrc);
    if (currentImageIndex === -1) currentImageIndex = 0;

    // Display image and info
    previewImage.src = imageGallery[currentImageIndex].src;
    filenameDisplay.textContent = imageGallery[currentImageIndex].filename || 'Image';

    // Setup download button
    downloadBtn.onclick = () => {
        const link = document.createElement('a');
        link.href = imageGallery[currentImageIndex].src;
        link.download = imageGallery[currentImageIndex].filename || 'image.jpg';
        link.click();
    };

    // Show/hide navigation buttons
    if (imageGallery.length > 1) {
        prevBtn.style.display = 'flex';
        nextBtn.style.display = 'flex';
        counter.textContent = `${currentImageIndex + 1} / ${imageGallery.length}`;
    } else {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
        counter.textContent = '';
    }

    // Show modal
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
};

// Close image preview modal
window.closeImagePreview = function() {
    const modal = document.getElementById('imagePreviewModal');
    modal.classList.remove('active');
    document.body.style.overflow = '';
    imageGallery = [];
};

// Navigate to previous image
window.navigatePrevImage = function() {
    if (imageGallery.length <= 1) return;

    currentImageIndex = (currentImageIndex - 1 + imageGallery.length) % imageGallery.length;
    updatePreviewImage();
};

// Navigate to next image
window.navigateNextImage = function() {
    if (imageGallery.length <= 1) return;

    currentImageIndex = (currentImageIndex + 1) % imageGallery.length;
    updatePreviewImage();
};

// Update preview image
function updatePreviewImage() {
    const previewImage = document.getElementById('previewImage');
    const filenameDisplay = document.getElementById('imagePreviewFilename');
    const counter = document.getElementById('imageCounter');
    const downloadBtn = document.getElementById('downloadImageBtn');

    previewImage.src = imageGallery[currentImageIndex].src;
    filenameDisplay.textContent = imageGallery[currentImageIndex].filename || 'Image';
    counter.textContent = `${currentImageIndex + 1} / ${imageGallery.length}`;

    // Update download button
    downloadBtn.onclick = () => {
        const link = document.createElement('a');
        link.href = imageGallery[currentImageIndex].src;
        link.download = imageGallery[currentImageIndex].filename || 'image.jpg';
        link.click();
    };
}

// Setup event listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Close button
    const closeBtn = document.getElementById('closeImagePreviewBtn');
    if (closeBtn) {
        closeBtn.addEventListener('click', closeImagePreview);
    }

    // Navigation buttons
    const prevBtn = document.getElementById('prevImageBtn');
    const nextBtn = document.getElementById('nextImageBtn');

    if (prevBtn) {
        prevBtn.addEventListener('click', navigatePrevImage);
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', navigateNextImage);
    }

    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('imagePreviewModal');
        if (!modal.classList.contains('active')) return;

        switch(e.key) {
            case 'Escape':
                closeImagePreview();
                break;
            case 'ArrowLeft':
                navigatePrevImage();
                break;
            case 'ArrowRight':
                navigateNextImage();
                break;
        }
    });

    // Close on background click
    const modal = document.getElementById('imagePreviewModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeImagePreview();
            }
        });
    }
});

    </script>

@endsection
