@extends('layouts.master')

@push('scripts')
    <!-- Select2 JS - Loaded via stack to ensure it stays after layout core scripts -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush

@section('title', 'Conversations')

@push('styles')
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <!-- Quill Rich Text Editor - Updated to v2.0.2 to fix DOMNodeInserted deprecation -->
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>

    <!-- Select2 CSS (same as phone-input component) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
@endpush

@section('content')

    <style>

        /* In this screen the header is scollable */
        .fixed-top{
            position: absolute !important;
        }

        .content-wrapper {
                padding: 10px 10px !important;
            }

      .content-wrapper .breadcrumb, .chatwoot-user-bar{
        display: none;
      }
      .content-wrapper{
        padding: 10px 20px;
      }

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

        .pin-indicator {
            font-size: 14px;
            margin-left: 5px;
            color: #8e83a3;
            transform: rotate(45deg);
        }

        .favorite-indicator {
            font-size: 14px;
            margin-left: 5px;
            color: #f5c542;
        }

        /* ── Group Chat Badge (Periskope group conversations) ──────────────── */
        .conversation-avatar {
            position: relative;
            flex-shrink: 0;
        }

        .group-chat-badge {
            position: absolute;
            bottom: -3px;
            right: -3px;
            width: 18px;
            height: 18px;
            background: linear-gradient(135deg, #7b2ff7, #9c27b0);
            border-radius: 50%;
            border: 2px solid #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
            box-shadow: 0 1px 4px rgba(123, 47, 247, 0.45);
        }

        .group-chat-badge i {
            font-size: 9px;
            color: #fff;
            line-height: 1;
        }

        .group-chat-label {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 10px;
            font-weight: 600;
            color: #7b2ff7;
            background: rgba(123, 47, 247, 0.08);
            border: 1px solid rgba(123, 47, 247, 0.25);
            border-radius: 10px;
            padding: 1px 6px;
            margin-left: 4px;
            vertical-align: middle;
            line-height: 1.5;
        }

        .group-chat-label i {
            font-size: 10px;
        }
        /* ─────────────────────────────────────────────────────────────────── */

        .assigned-agent {
            color: #6c757d;
            font-size: 11px;
            margin-top: 2px;
            display: flex;
            flex-wrap: wrap;
            gap: 3px;
        }

        /* Bulk Selection Styles */
        .conversation-checkbox {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            cursor: pointer;
            z-index: 10;
            accent-color: #007bff;
        }

        /* Select2 styling for SweetAlert (matching phone-input component) */
        .swal2-popup .select2-container {
            z-index: 10000 !important;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-selection {
            min-height: 42px;
            border: 1px solid #d1d3e2;
            border-radius: 0.35rem;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-dropdown {
            min-width: 100% !important;
            border: 1px solid #d1d3e2;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-results__option {
            padding: 10px 15px;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-results__option--highlighted {
            background-color: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-selection__choice {
            background-color: #667eea !important;
            border-color: #667eea !important;
            color: white !important;
            padding: 4px 10px;
            margin: 3px;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-selection__choice__remove {
            color: white !important;
            margin-right: 5px;
        }

        .swal2-popup .select2-container--bootstrap-5 .select2-search__field {
            border: 1px solid #d1d3e2;
            border-radius: 4px;
            padding: 6px;
        }

        /* Select2 in Bootstrap 5 Input Groups */
        .input-group > .select2-container--bootstrap-5 {
            position: relative;
            flex: 1 1 auto;
            width: 1% !important;
        }

        .input-group > .select2-container--bootstrap-5 .select2-selection {
            border-top-right-radius: 0 !important;
            border-bottom-right-radius: 0 !important;
            height: 100% !important;
        }

        /* Fix for Select2 dropdown in modal z-index */
        .select2-container--open {
            z-index: 1000000 !important;
        }

        .conversation-item {
            position: relative;
            padding-left: 35px;
            /* Make room for checkbox */
        }

        .conversation-item.selected {
            background: linear-gradient(to right, rgba(33, 150, 243, 0.1) 0%, transparent 100%);
            border-left: 3px solid #2196F3 !important;
        }

        .conversation-item.selected .conversation-checkbox {
            opacity: 1;
        }

        /* Search Match Navigation */
        .search-match-nav {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            padding: 6px 10px;
            gap: 8px;
            z-index: 1000;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .search-match-text {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
            min-width: 55px;
            text-align: center;
            font-family: inherit;
        }

        .search-match-nav .btn-icon {
            padding: 4px;
            border: none;
            background: transparent;
            color: #6c757d;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            cursor: pointer;
        }

        .search-match-nav .btn-icon:hover {
            background: #f8f9fa;
            color: #212529;
        }

        .search-match-nav .btn-icon i {
            font-size: 18px;
            line-height: 1;
        }

        .search-match-nav .divider {
            width: 1px;
            height: 18px;
            background: #e9ecef;
            margin: 0 2px;
        }

        mark.search-highlight {
            background-color: #ffeeba;
            color: #856404;
            padding: 2px 0;
            border-radius: 2px;
            transition: all 0.2s ease;
        }

        mark.search-highlight.active-match {
            background-color: #ff9800;
            color: #fff;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.4);
            border-radius: 4px;
            padding: 2px 4px;
            font-weight: bold;
        }

        /* Conversation Search Overlay */
        .conversation-search-wrapper {
            position: relative;
        }

        #conversationSearchInputContainer {
            position: absolute;
            right: 100%;
            top: 50%;
            transform: translateY(-50%);
            /* z-index: 1050; */
            margin-right: 10px !important;
            width: 280px;
            display: none;
            align-items: center;
            gap: 6px;
        }

        #conversationSearchInput {
            width: 100%;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            border-radius: 20px;
            padding: 8px 15px;
            transition: all 0.3s ease;
        }

        @media (max-width: 768px) {
            .search-results-header{
                top: 30px !important;
            }
            .search-results-list{
                margin-top: 20px;
            }

            .message-input-area{
                padding: 0px !important;
            }

            #conversationSearchInputContainer {
                position: absolute;
                top: 50px;
                /* left: 10px; */
                right: -30px;
                width: max-content;
                transform: none;
                z-index: 1;
            }
        }

        /* Bulk Actions Toolbar */
        .bulk-actions-toolbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 15px;
            margin: 0 0 10px 0;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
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

        .bulk-actions-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            /* flex-wrap: wrap; */
            flex-direction: column;
            align-items: stretch;
        }

        .bulk-actions-count {
            color: white;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }

        .bulk-actions-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .bulk-actions-buttons .btn {
            font-size: 12px;
            padding: 4px 10px;
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
        }

        .bulk-actions-buttons .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .bulk-actions-buttons .btn i {
            font-size: 14px;
            margin-right: 3px;
        }

        /* Responsive adjustments for bulk actions */
        @media (max-width: 768px) {
            .bulk-actions-content {
                flex-direction: column;
                align-items: stretch;
            }

            .bulk-actions-buttons {
                justify-content: center;
            }

            .bulk-actions-buttons .btn {
                flex: 1;
                /* min-width: 80px; */
            }

            .bulk-actions-buttons .btn-text{
            display: none;
            }

        }

        /* // Filter Tabs Responsive Start */
        .conversation-tabs #filterTabs {
            overflow-y: hidden;
            overflow-x: auto;
            flex-wrap: nowrap;
        }

        .conversation-tabs #filterTabs::-webkit-scrollbar {
            height: 5px;
        }

        .conversation-tabs #filterTabs::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .conversation-tabs #filterTabs::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .conversation-tabs #filterTabs::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* // Filter Tabs Responsive End */

        /* NEW: Assignment badges styling */
        .assigned-agent .badge {
            font-size: 10px;
            padding: 2px 6px;
            margin-right: 4px;
            font-weight: 500;
            border-radius: 3px;
            display: inline-flex;
            align-items: center;
            min-width: 0;
            max-width: 100%;
        }

        .assigned-agent .badge.bg-success {
            background-color: #28a745 !important;
        }

        .assigned-agent .badge.bg-info {
            background-color: #17a2b8 !important;
        }

        .assigned-agent .badge.bg-secondary {
            background-color: #6c757d !important;
        }

        .assigned-agent .badge i {
            font-size: 10px;
            margin-right: 2px;
        }

        .assigned-owner-badge,
        .assigned-assistant-count-badge {
            max-width: 120px;
            min-width: 0;
        }

        .assigned-agent-text {
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            width: 100%;
            min-width: 0;
        }

        @media (max-width: 768px) {

            .assigned-owner-badge,
            .assigned-assistant-count-badge {
                max-width: 95px;
            }
        }

        @media (max-width: 480px) {

            .assigned-owner-badge,
            .assigned-assistant-count-badge {
                max-width: 75px;
            }
        }

        /* Filter tabs styling */
        #filterTabs .nav-link {
            font-size: 13px;
            padding: 3px 12px;
            border-radius: 0;
            border-color: transparent;
            border-right: 1px solid #ebedf2;
            white-space: nowrap;
        }

        #filterTabs .nav-item:last-child .nav-link {
            border-right: 0;
        }

        #filterTabs .nav-link.active,
        #filterTabs .nav-link:hover {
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

            .contact-details small {
                font-size: 12px;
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
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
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
            background: rgba(0, 0, 0, 0.5);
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

        /* Conversation Info Modal */
        .conversation-info-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(2px);
        }

        .conversation-info-modal.show {
            display: flex;
        }

        .conversation-info-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            min-width: 350px;
            max-width: 90%;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: modalFadeIn 0.3s ease-out;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        #copyConversationLinkBtn {
            padding: 12px 32px;
            font-weight: 600;
            font-size: 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        #copyConversationLinkBtn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
        }

        #copyConversationLinkBtn:active {
            transform: translateY(0);
        }

        /* Responsive styles for conversation info modal */
        @media (max-width: 576px) {
            .conversation-info-content {
                min-width: 280px;
                padding: 20px;
            }

            #copyConversationLinkBtn {
                padding: 10px 24px;
                font-size: 14px;
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .conversation-info-content {
                min-width: 300px;
            }
        }

        /* Group Info Modal */
        .group-info-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(2px);
        }

        .group-info-modal.show {
            display: flex;
        }

        .group-info-content {
            background: white;
            padding: 0;
            border-radius: 12px;
            min-width: 420px;
            max-width: 560px;
            width: 90%;
            max-height: 80vh;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: modalFadeIn 0.3s ease-out;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .group-info-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }

        .group-info-header h5 {
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .group-info-header .btn-close {
            filter: brightness(0) invert(1);
            opacity: 0.8;
        }

        .group-info-header .btn-close:hover {
            opacity: 1;
        }

        .group-info-body {
            padding: 0;
            overflow-y: auto;
            flex: 1;
        }

        .group-info-summary {
            padding: 16px 24px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }

        .group-info-summary .summary-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 4px 0;
            font-size: 13px;
            color: #495057;
        }

        .group-info-summary .summary-item i {
            font-size: 16px;
            color: #667eea;
            width: 20px;
            text-align: center;
        }

        .participant-section-title {
            padding: 12px 24px 8px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
        }

        .participant-list {
            padding: 0 12px 12px;
        }

        .participant-item {
            display: flex;
            align-items: center;
            padding: 10px 12px;
            border-radius: 8px;
            transition: background-color 0.15s;
            gap: 12px;
        }

        .participant-item:hover {
            background-color: #f8f9fa;
        }

        .participant-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color: #fff;
            flex-shrink: 0;
        }

        .participant-avatar.admin {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .participant-avatar.member {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .participant-avatar.internal {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .participant-avatar.inactive {
            background: #adb5bd;
        }

        .participant-details {
            flex: 1;
            min-width: 0;
        }

        .participant-name {
            font-weight: 500;
            font-size: 14px;
            color: #212529;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .participant-name .badge {
            font-size: 10px;
            font-weight: 500;
            padding: 2px 6px;
        }

        .participant-phone {
            font-size: 12px;
            color: #6c757d;
            margin-top: 2px;
        }

        .participant-item.inactive-participant {
            opacity: 0.6;
        }

        .participant-item.inactive-participant .participant-name {
            text-decoration: line-through;
            color: #6c757d;
        }

        .group-info-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            color: #6c757d;
        }

        .group-info-empty {
            text-align: center;
            padding: 40px 24px;
            color: #6c757d;
        }

        .group-info-empty i {
            font-size: 48px;
            margin-bottom: 12px;
            opacity: 0.5;
        }

        @media (max-width: 576px) {
            .group-info-content {
                min-width: 300px;
                max-width: 95%;
            }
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
            min-width: 0;
        }

        .conversation-tag-icon:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .conversation-tag-icon i {
            font-size: 10px;
            color: white;
            flex-shrink: 0;
        }

        .conversation-tag-name {
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 80px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .conversation-tag-icon {
                max-width: 100px;
                font-size: 10px;
                padding: 2px 6px;
            }

            .conversation-tag-name {
                max-width: 64px;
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

            .conversation-tag-name {
                max-width: 52px;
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
            min-width: 0;
        }

        .conversation-label-badge:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .conversation-label-badge i {
            font-size: 10px;
            flex-shrink: 0;
        }

        .label-name {
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 80px;
        }

        /* Responsive adjustments for labels */
        @media (max-width: 768px) {
            .conversation-label-badge {
                max-width: 100px;
                font-size: 10px;
            }

            .label-name {
                max-width: 64px;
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
        mark,
        mark.search-highlight {
            background-color: #ffeb3b;
            padding: 2px 4px;
            border-radius: 3px;
            font-weight: 600;
            color: #000;
            box-shadow: 0 0 0 2px rgba(255, 235, 59, 0.3);
            animation: highlightPulse 2s ease-in-out;
        }

        @keyframes highlightPulse {

            0%,
            100% {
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
            background: rgba(0, 0, 0, 0.5);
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

        /* Reply & Quoted Message Styles */
        .reply-preview {
            background: #f0f2f5;
            border-left: 4px solid #7b2ff7;
            border-radius: 8px;
            padding: 8px 12px;
            margin: 0 15px 10px 15px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideUpReply 0.2s ease-out;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
        }

        @keyframes slideUpReply {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .reply-preview-content {
            flex: 1;
            min-width: 0;
        }

        .reply-preview-sender {
            font-weight: 600;
            font-size: 13px;
            color: #7b2ff7;
            margin-bottom: 2px;
        }

        .reply-preview-text {
            font-size: 13px;
            color: #667781;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .reply-preview-close {
            background: none;
            border: none;
            color: #667781;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background-color 0.2s;
        }

        .reply-preview-close:hover {
            background-color: rgba(0,0,0,0.05);
        }

        .message-item {
            width: 100%;
            position: relative;
            transition: background-color 0.2s;
        }

        .message-item:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .message-reply-btn {
            position: absolute;
            top: 50%;
            right: -45px;
            transform: translateY(-50%) scale(0.8);
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            cursor: pointer;
            opacity: 0;
            transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            z-index: 1000;
            pointer-events: auto !important;
        }

        .message-item:hover .message-reply-btn {
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }

        .message-reply-btn:hover {
            background-color: #f8f9fa;
            color: #7b2ff7;
            transform: translateY(-50%) scale(1.1);
        }

        .message-reply-btn i {
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .message-item.outgoing .message-reply-btn {
            right: auto;
            left: -45px;
            transform: translateY(-50%) scale(0.8);
        }

        .message-item.outgoing:hover .message-reply-btn {
            transform: translateY(-50%) scale(1);
        }

        .message-content {
            position: relative;
            overflow: visible !important;
        }

        /* Quoted message in bubble */
        .quoted-message {
            background: rgba(0, 0, 0, 0.05);
            border-left: 3px solid #7b2ff7;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 8px;
            font-size: 13px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .quoted-message:hover {
            background: rgba(0, 0, 0, 0.08);
        }

        .quoted-message-sender {
            font-weight: 600;
            color: #7b2ff7;
            margin-bottom: 2px;
            font-size: 12px;
        }

        .quoted-message-text {
            color: #495057;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-size: 12.5px;
            line-height: 1.4;
        }

        .quoted-message-media {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 4px;
            color: #667781;
            font-size: 12px;
        }

        .quoted-message-media i {
            font-size: 14px;
        }

        .highlight-message {
            animation: highlightPulseMessage 2s ease-out;
        }

        @keyframes highlightPulseMessage {
            0% { background-color: rgba(123, 47, 247, 0.2); }
            100% { background-color: transparent; }
        }


        .tag-item:hover {
            opacity: 0.8;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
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

            .reply-preview-text {
            width: calc(100vw - 258px);
        }

            .assign-tags-content {
                min-width: 95%;
                padding: 15px;
            }

            .tags-list {
                max-height: 250px;
            }
        }

        /* Create Group Modal */
        .create-group-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(2px);
        }

        .create-group-modal.show {
            display: flex;
            animation: modalFadeIn 0.3s ease-out;
        }

        .create-group-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .create-group-header {
            padding: 20px 24px 16px;
            border-bottom: 1px solid #e9ecef;
        }

        .create-group-header h5 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
        }

        .create-group-body {
            padding: 20px 24px;
            flex: 1;
            overflow-y: auto;
        }

        .profile-image-upload {
            text-align: center;
            margin-bottom: 24px;
        }

        .profile-image-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 2px dashed #dee2e6;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.2s ease;
            overflow: hidden;
        }

        .profile-image-preview:hover {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .profile-image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-image-preview i {
            font-size: 32px;
            color: #6c757d;
        }

        .profile-image-preview.has-image {
            border-style: solid;
            border-color: #667eea;
        }

        .profile-image-preview.has-image i {
            display: none;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
            font-size: 0.9rem;
        }

        .form-control {
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 10px 34px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .form-control.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }

        .invalid-feedback {
            display: block;
            color: #dc3545;
            font-size: 0.8rem;
            margin-top: 4px;
        }

        .search-input-container {
            position: relative;
            margin-bottom: 16px;
        }

        .search-input-container .form-control {
            padding-right: 40px;
        }

        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 16px;
        }

        .users-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            margin-bottom: 16px;
        }

        .user-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f3f4;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-item:hover {
            background: #f8f9fa;
        }

        .user-item.selected {
            background: #e8f0fe;
            border-left: 3px solid #667eea;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 500;
            font-size: 14px;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 500;
            color: #333;
            margin-bottom: 2px;
        }

        .user-phone {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .user-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid #dee2e6;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .user-item.selected .user-checkbox {
            background: #667eea;
            border-color: #667eea;
        }

        .user-checkbox i {
            color: white;
            font-size: 12px;
            display: none;
        }

        .user-item.selected .user-checkbox i {
            display: block;
        }

        .selected-members-preview {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .selected-members-title {
            font-weight: 500;
            color: #495057;
            margin-bottom: 12px;
            font-size: 0.9rem;
        }

        .selected-members-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .selected-member-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #667eea;
            color: white;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .remove-member {
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.2s;
        }

        .remove-member:hover {
            opacity: 1;
        }

        .create-group-footer {
            padding: 16px 24px 20px;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .btn-create-group {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 24px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-create-group:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-create-group:disabled {
            background: #adb5bd;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-create-group .spinner-border {
            width: 16px;
            height: 16px;
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
            display: none;
        }

        .loading-overlay.show {
            display: flex;
        }

        /* Responsive styles */
        @media (max-width: 576px) {
            .create-group-content {
                margin: 10px;
                max-width: none;
            }

            .create-group-header, .create-group-body, .create-group-footer {
                padding-left: 16px;
                padding-right: 16px;
            }

            .profile-image-preview {
                width: 80px;
                height: 80px;
            }

            .user-item {
                padding: 10px 12px;
            }

            .create-group-footer {
                flex-direction: column;
            }
        }

        /* Assign Labels Modal */
        .assign-labels-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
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
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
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
            margin-bottom: 0 !important;
        }

        /* Message content wrapper - constrains bubble width */
        .message-content {
            max-width: 70%;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        /* Group chat sender name label above message bubble */
        .group-sender-name {
            font-size: 12px;
            font-weight: 600;
            padding: 0 4px 2px 4px;
            line-height: 1.3;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }

        .group-sender-name .sender-name-text {
            font-weight: 600;
        }

        .group-sender-name .sender-phone-text {
            font-size: 10px;
            font-weight: 400;
            opacity: 0.65;
        }

        /* @mention tag styling in group chat messages */
        .mention-tag {
            color: #075e54;
            font-weight: 600;
            background: rgba(7, 94, 84, 0.08);
            border-radius: 3px;
            padding: 0 3px;
            cursor: default;
        }
        .message-item.incoming .mention-tag {
            color: #075e54;
        }
        .message-item.outgoing .mention-tag {
            color: #025a4e;
            background: rgba(2, 90, 78, 0.1);
        }

        /* CRM sender label on outgoing messages in group chats (multi-user attribution) */
        .group-sender-name.crm-sender {
            text-align: right;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
        }
        .crm-badge {
            font-size: 9px;
            font-weight: 700;
            background: rgba(0, 0, 0, 0.08);
            color: #555;
            border-radius: 3px;
            padding: 1px 4px;
            letter-spacing: 0.5px;
            line-height: 1.2;
        }

        /* @mention dropdown (WhatsApp-style participant picker) */
        .mention-dropdown {
            position: absolute;
            bottom: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px 8px 0 0;
            box-shadow: 0 -4px 16px rgba(0,0,0,0.12);
            max-height: 240px;
            overflow-y: auto;
            z-index: 1050;
            margin-bottom: 2px;
        }
        .mention-dropdown-list {
            padding: 4px 0;
        }
        .mention-dropdown-item {
            display: flex;
            align-items: center;
            padding: 8px 14px;
            cursor: pointer;
            transition: background 0.15s;
            gap: 10px;
        }
        .mention-dropdown-item:hover,
        .mention-dropdown-item.active {
            background: #f0f2f5;
        }
        .mention-dropdown-item .mention-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #075e54;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            flex-shrink: 0;
        }
        .mention-dropdown-item .mention-info {
            flex: 1;
            min-width: 0;
        }
        .mention-dropdown-item .mention-name {
            font-size: 13px;
            font-weight: 500;
            color: #111;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mention-dropdown-item .mention-phone {
            font-size: 11px;
            color: #667781;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mention-dropdown-item .mention-admin-badge {
            font-size: 9px;
            font-weight: 600;
            color: #075e54;
            background: rgba(7, 94, 84, 0.1);
            border-radius: 3px;
            padding: 1px 5px;
            flex-shrink: 0;
        }
        .mention-dropdown-empty {
            padding: 12px 14px;
            font-size: 13px;
            color: #8696a0;
            text-align: center;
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
            line-height: 1.5;
            max-width: 100%;
        }

        .message-text p {
            margin: 0;
            line-height: 1.5;
        }

        .message-text p:last-child {
            margin-bottom: 0;
        }

        /* Reduce spacing between consecutive paragraphs */
        .message-text p+p {
            margin-top: 0;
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

        /* ============================================
                       SOFT DELETE MESSAGES STYLES
                       ============================================ */

        /* Deleted Message Placeholder */
        .deleted-message-placeholder {
            background: #F5F5F5;
            border: 1px dashed #CCCCCC;
            border-radius: 6px;
            padding: 6px 10px;
            display: inline-flex;
            flex-direction: row;
            gap: 6px;
            font-style: italic;
            color: #999999;
            align-items: center;
            font-size: 12px;
            max-width: fit-content;
        }

        .deleted-message-placeholder i {
            font-size: 14px;
            color: #999999;
            flex-shrink: 0;
        }

        .deleted-message-placeholder span {
            font-size: 12px;
            color: #666666;
            white-space: nowrap;
        }

        .deleted-message-placeholder .deleted-timestamp {
            font-size: 10px;
            color: #BBBBBB;
            margin-left: 4px;
            white-space: nowrap;
        }

        /* Message Delete Button */
        /* .message-delete-btn {
                        position: absolute;
                        top: 8px;
                        right: 8px;
                        background: rgba(255, 255, 255, 0.9);
                        border: 1px solid #DDD;
                        border-radius: 50%;
                        width: 28px;
                        height: 28px;
                        display: none;
                        align-items: center;
                        justify-content: center;
                        cursor: pointer;
                        transition: all 0.2s;
                        z-index: 10;
                    } */
        /*
                    .message-delete-btn i {
                        font-size: 16px;
                        color: #DC3545;
                    } */
        /*
                    .message-delete-btn:hover {
                        background: #FEE;
                        border-color: #DC3545;
                        transform: scale(1.1);
                    } */

        /* Show delete button on hover */
        /* .message-item:hover .message-delete-btn {
                        display: flex;
                    } */

        /* Hide delete button for incoming messages */
        /* .message-item.incoming .message-delete-btn {
                        display: none !important;
                    } */

        /* Disabled delete button state */
        /* .message-delete-btn:disabled {
                        cursor: not-allowed !important;
                    } */

        /* Position message-content relatively for absolute delete button */
        .message-item .message-content {
            position: relative;
        }

        /* ============================================
                       END SOFT DELETE MESSAGES STYLES
                       ============================================ */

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
        .attachment-video-download-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(17, 27, 33, 0.72);
            color: #ffffff;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.28);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 2;
            transition: background 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .attachment-video-download-btn:hover {
            background: rgba(17, 27, 33, 0.88);
            color: #ffffff;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.32);
        }

        .attachment-video-download-btn i {
            font-size: 18px;
            line-height: 1;
        }

        .attachment-image-download-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(17, 27, 33, 0.6);
            color: #ffffff;
            cursor: pointer;
            z-index: 10;
            transition: all 0.2s ease;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .attachment-image-download-btn:hover {
            background: rgba(17, 27, 33, 0.8);
            transform: scale(1.1);
            color: #ffffff;
        }

        .message-item.outgoing .attachment-image-download-btn {
            background: rgba(255, 255, 255, 0.2);
        }

        .message-item.outgoing .attachment-image-download-btn:hover {
            background: rgba(255, 255, 255, 0.4);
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
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
        }

        .attachment-video-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.6);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        /* Audio attachments - WhatsApp style */
        .attachment-audio {
            background: #f0f2f5;
            border-radius: 8px;
            padding: 10px;
            margin-top: 5px;
            width: 100%;
            max-width: 300px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            border: 1px solid #e9ecef;
        }

        .attachment-audio-player {
            width: 100%;
            height: 35px;
        }

        .attachment-audio-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #667781;
        }

        .attachment-audio-download {
            color: #667781;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .attachment-audio-download:hover {
            color: #7b2ff7;
        }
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
            min-width: 150px;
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

        .message-item.outgoing .attachment-video-download-btn {
            background: rgba(17, 27, 33, 0.64);
            color: #ffffff;
        }

        .message-item.outgoing .attachment-video-download-btn:hover {
            background: rgba(17, 27, 33, 0.84);
            color: #ffffff;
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

        .chat-header .contact-info {
            flex: 1;
            min-width: 0;
        }

        .contact-details {
            min-width: 0;
            overflow: hidden;
        }

        .contact-details .contact-name,
        .contact-details .contact-channel,
        .contact-details .contact-phone-email {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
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

            0%,
            100% {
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
            padding: 7px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            animation: slideDown 0.2s ease-out;
            position: relative;
            bottom: auto;
            width: 100%;
            max-height: 120px;
            overflow-y: auto;
            flex-shrink: 0;
            margin-bottom: 8px;
            border-radius: 8px;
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
            cursor: pointer;
            transition: transform 0.2s;
        }

        .preview-thumbnail img:hover,
        .preview-thumbnail video:hover {
            transform: scale(1.05);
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

        /* Multi-selection Preview Grid */
        .preview-grid {
            display: flex;
            flex-wrap: wrap;
            /* grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); */
            gap: 7px;
            /* padding: 5px; */
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
            overflow-y: auto;
            max-height: 100px;
        }

        .file-preview-card {
            position: relative;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.2s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            width: 75px;
        }

        .file-preview-card:hover {
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }

        .file-preview-thumbnail {
            width: 100%;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            overflow: hidden;
            cursor: pointer;
        }

        .file-preview-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.2s;
        }

        .file-preview-thumbnail:hover img {
            transform: scale(1.1);
        }

        .file-preview-info {
            padding: 6px;
            font-size: 11px;
            border-top: 1px solid #f0f0f0;
        }

        .file-preview-filename {
            font-weight: 600;
            color: #212529;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-preview-filesize {
            color: #6c757d;
            margin-top: 1px;
        }

        .btn-remove-preview {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 20px;
            height: 20px;
            border: none;
            background: rgba(220, 53, 69, 0.9);
            color: white;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            transition: all 0.2s;
            z-index: 10;
        }

        .btn-remove-preview:hover {
            background: rgba(220, 53, 69, 1);
            transform: scale(1.1);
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
        .message-input-area {
            background: white;
            padding: 5px 20px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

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
            display: none;
            /* Hidden on desktop */
        }

        .desktop-only-btn {
            display: flex;
            /* Visible on desktop */
        }

        /* Mobile responsive - show three-dot menu, hide individual buttons */
        @media (max-width: 767.98px) {
            .mobile-only-menu {
                display: block;
                /* Show on mobile */
                position: relative;
            }

            .desktop-only-btn {
                display: none !important;
                /* Hide on mobile */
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

        .message-input-area.drag-over {
            outline: 2px dashed #0d6efd;
            outline-offset: -4px;
            background: #eef5ff;
        }

        /* Read-only indicator styling */
        .read-only-indicator {
            padding: 0;
            border-top: 1px solid #e0e0e0;
        }

        .read-only-indicator .alert {
            border-radius: 0;
            padding: 12px 16px;
            font-size: 13px;
            background: linear-gradient(135deg, #e8f4fd 0%, #d6eaf8 100%);
            border: none;
            color: #2c3e50;
        }

        .read-only-indicator .alert i {
            font-size: 18px;
            color: #3498db;
        }

        /* Group left/removed indicator styling */
        .group-left-indicator {
            padding: 0;
            border-top: 1px solid #e0e0e0;
        }

        .group-left-indicator .alert {
            border-radius: 0;
            padding: 12px 16px;
            font-size: 13px;
            background: linear-gradient(135deg, #fdf2e8 0%, #fde8d6 100%);
            border: none;
            color: #7a4a1e;
        }

        .group-left-indicator .alert i {
            font-size: 20px;
            color: #e67e22;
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
            color: #000;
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
            to {
                transform: translate(-50%, -50%) rotate(360deg);
            }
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

        .channel-tab.active {
            background: var(--bs-primary);
            color: white;
        }

        /* ============================================
                   FILTER SIDEBAR STYLES
                   ============================================ */

        /* Filter Badge on Button */
        .filter-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        #filterToggleBtn {
            position: relative;
            padding: 7px;
        }

        .btn-more {
            padding: 7px;
        }

        #filterToggleBtn.has-filters {
            background: #e7f3ff;
            border-color: #007bff;
            color: #007bff;
        }

        /* Filter Sidebar Container */
        .filter-sidebar {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 10000;
            display: flex;
            flex-direction: column;
            transition: right 0.3s ease;
        }

        .filter-sidebar.show {
            right: 0;
        }

        /* Filter Sidebar Header */
        .filter-sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #8e83a3 0%, #7a6f91 100%);
            color: white;
        }

        .filter-sidebar-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: white;
        }

        .filter-sidebar-header .btn-close {
            filter: invert(1);
            opacity: 0.8;
        }

        .filter-sidebar-header .btn-close:hover {
            opacity: 1;
        }

        /* Filter Sidebar Body */
        .filter-sidebar-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        /* Custom scrollbar for filter sidebar body */
        .filter-sidebar-body::-webkit-scrollbar {
            width: 8px;
        }

        .filter-sidebar-body::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .filter-sidebar-body::-webkit-scrollbar-thumb {
            background: #8e83a3;
            border-radius: 4px;
        }

        .filter-sidebar-body::-webkit-scrollbar-thumb:hover {
            background: #7a6f91;
        }

        /* Filter Sidebar Footer */
        .filter-sidebar-footer {
            padding: 20px;
            border-top: 1px solid #e0e0e0;
            background: #f8f9fa;
        }

        /* Active Filters Summary */
        .active-filters-summary {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .active-filters-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .active-filter-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: #e7f3ff;
            border: 1px solid #90caf9;
            border-radius: 16px;
            font-size: 12px;
            color: #1976d2;
            font-weight: 500;
        }

        .active-filter-chip i {
            cursor: pointer;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .active-filter-chip i:hover {
            opacity: 1;
            color: #dc3545;
        }

        /* Filter Sections */
        .filter-section {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 12px;
            overflow: hidden;
        }

        .filter-section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.2s;
            font-weight: 500;
            color: #495057;
        }

        .filter-section-header:hover {
            background: #e9ecef;
        }

        .filter-section-header i:first-child {
            font-size: 18px;
            color: #8e83a3;
        }

        .filter-section-header .ms-auto {
            margin-left: auto;
            transition: transform 0.2s;
        }

        .filter-section-header.collapsed .ms-auto {
            transform: rotate(-90deg);
        }

        .filter-section-content {
            max-height: 400px;
            overflow-y: auto;
            overflow-x: hidden;
            transition: max-height 0.3s ease;
        }

        .filter-section-content.collapsed {
            max-height: 0;
            overflow: hidden;
        }

        /* Custom scrollbar for filter sections */
        .filter-section-content::-webkit-scrollbar {
            width: 6px;
        }

        .filter-section-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .filter-section-content::-webkit-scrollbar-thumb {
            background: #8e83a3;
            border-radius: 3px;
        }

        .filter-section-content::-webkit-scrollbar-thumb:hover {
            background: #7a6f91;
        }

        /* Channel Filter Dropdown Styles */
        .channel-tabs-container {
            position: relative;
            display: flex;
            align-items: center;
            /* flex-wrap: wrap; */
            gap: 10px;
            padding: 10px 15px;
            background: white;
            border-bottom: 1px solid #e3e6f0;
        }

        /* Empty State Styling */
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
            background: #f8f9fa;
            border-radius: 12px;
            border: 2px dashed #dee2e6;
            margin: 15px 0;
            width: 100%;
        }

        .empty-state-content {
            max-width: 500px;
            margin: 0 auto;
        }

        .empty-state i {
            font-size: 48px;
            color: #adb5bd;
            margin-bottom: 15px;
            display: block;
        }

        .empty-state h5 {
            font-weight: 600;
            margin-bottom: 10px;
            color: #495057;
        }

        .empty-state p {
            color: #6c757d;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .empty-state .btn {
            padding: 10px 25px;
            font-weight: 500;
            border-radius: 8px;
        }

        .filtered-out-state {
            padding: 15px;
            text-align: center;
            width: 100%;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 5px 0;
            border: 1px solid #e3e6f0;
        }

        .channel-filter-dropdown {
            position: relative;
        }

        .channel-filter-btn {
            padding: 5px 12px;
            border-color: #d1d5db;
        }

        .channel-filter-btn:hover {
            background: #f3f4f6;
        }

        .channel-filter-dropdown-menu {
            position: absolute;
            left: 0;
            top: 100%;
            margin-top: 5px;
            min-width: 350px;
            max-width: 400px;
            background: white;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            z-index: 1000;
            max-height: 500px;
            display: flex;
            flex-direction: column;
        }

        .channel-filter-dropdown-menu .dropdown-header {
            padding: 12px 15px;
            border-bottom: 1px solid #e3e6f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f9fafb;
            border-radius: 8px 8px 0 0;
        }

        .channel-filter-dropdown-menu .dropdown-header h6 {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }

        .btn-close-dropdown {
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0;
            font-size: 18px;
        }

        .btn-close-dropdown:hover {
            color: #374151;
        }

        .channel-filter-dropdown-menu .dropdown-content {
            padding: 10px;
            overflow-y: auto;
            max-height: calc(70vh - 60px);
        }

        .company-section {
            margin-bottom: 12px;
        }

        .company-header {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            background: #f3f4f6;
            border-radius: 6px;
            margin-bottom: 6px;
            cursor: pointer;
        }

        .company-header:hover {
            background: #e5e7eb;
        }

        .company-checkbox {
            margin-right: 10px;
            cursor: pointer;
        }

        .company-name {
            font-weight: 600;
            font-size: 13px;
            color: #374151;
            flex: 1;
        }

        .channels-list {
            padding-left: 25px;
        }

        .channel-item {
            display: flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 4px;
            margin-bottom: 4px;
        }

        .channel-item:hover {
            background: #f9fafb;
        }

        .channel-checkbox {
            margin-right: 10px;
            cursor: pointer;
        }

        .channel-label {
            font-size: 12px;
            color: #6b7280;
            flex: 1;
            cursor: pointer;
        }

        .channel-type-icon {
            font-size: 14px;
            margin-left: 5px;
            color: #9ca3af;
        }

        /* Responsive styles for channel filter dropdown */
        @media (max-width: 768px) {
            .channel-filter-dropdown-menu {
                position: absolute;
                /* right: 10px;
                left: 10px; */
                /* top: 20px; */
                /* bottom: 20px; */
                /* min-width: unset;
                max-width: unset; */
                width: calc(100% - 20px);
                max-height: 60vh;
            }

             .channel-filter-dropdown-menu .dropdown-header{
                max-width: calc(100vw - 40px);
             }

             .channel-filter-dropdown-menu .dropdown-content{
                max-width: calc(100vw - 40px);
             }

            .channel-tabs-container {
                /* flex-wrap: wrap; */
                padding: 8px 10px;
            }

            .channel-filter-btn {
                padding: 4px 10px;
            }

            .channel-filter-dropdown-menu .dropdown-content {
                max-height: calc(60vh - 60px);
            }

            .company-name {
                font-size: 12px;
            }

            .channel-label {
                font-size: 11px;
            }
            #filterToggleBtn {
            padding: 7px;
            }
            .btn-more {
            padding: 7px;
            }
        }

        @media (max-width: 480px) {
            .channel-filter-dropdown-menu {
                /* bottom: 50px; */
                max-height: 70vh;
            }

            .channel-filter-dropdown-menu .dropdown-content {
                max-height: calc(70vh - 60px);
            }

            .channel-tabs-container {
                padding: 6px 8px;
            }

            .company-header {
                padding: 6px 8px;
            }

            .channel-item {
                padding: 4px 8px;
            }
        }

        /* Filter Options List */
        .filter-options-list {
            padding: 12px 15px;
        }

        .filter-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            cursor: pointer;
        }

        .filter-option input[type="checkbox"],
        .filter-option input[type="radio"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: #8e83a3;
        }

        .filter-option label {
            cursor: pointer;
            margin: 0;
            flex: 1;
            font-size: 14px;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-option:hover {
            background: #f8f9fa;
            border-radius: 4px;
        }

        /* Tag Filter Items */
        .filter-tag-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            cursor: pointer;
        }

        .filter-tag-item:hover {
            background: #f8f9fa;
            border-radius: 4px;
        }

        .filter-tag-item input[type="checkbox"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: #8e83a3;
        }

        .filter-tag-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .filter-tag-item label {
            cursor: pointer;
            margin: 0;
            flex: 1;
            font-size: 14px;
            color: #495057;
        }

        /* Label Filter Items */
        .filter-label-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            cursor: pointer;
        }

        .filter-label-item:hover {
            background: #f8f9fa;
            border-radius: 4px;
        }

        .filter-label-item input[type="checkbox"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: #8e83a3;
        }

        .filter-label-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .filter-label-item label {
            cursor: pointer;
            margin: 0;
            flex: 1;
            font-size: 14px;
            color: #495057;
        }

        /* Agent Filter Items */
        .filter-agent-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
            cursor: pointer;
        }

        .filter-agent-item:hover {
            background: #f8f9fa;
            border-radius: 4px;
        }

        .filter-agent-item input[type="checkbox"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: #8e83a3;
        }

        .filter-agent-item label {
            cursor: pointer;
            margin: 0;
            flex: 1;
            font-size: 14px;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Custom Date Range */
        .custom-date-range {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
            margin-top: 10px;
        }

        /* Filter Sidebar Overlay */
        .filter-sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: none;
            transition: opacity 0.3s ease;
        }

        .filter-sidebar-overlay.show {
            display: block;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .filter-sidebar {
                width: 100%;
                right: -100%;
            }

            .filter-sidebar.show {
                right: 0;
            }
        }

        /* Loading Overlay */
        #pageLoadingOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 99999;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #pageLoadingOverlay .loading-content {
            text-align: center;
            padding: 30px;
            background: rgba(115, 102, 255, 0.2);
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }

        #pageLoadingOverlay .spinner-border {
            width: 3rem;
            height: 3rem;
            border-width: 0.3em;
        }

        /* Custom Toast Messages */
        .custom-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 350px;
            max-width: 400px;
            margin-bottom: 10px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15), 0 4px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .custom-toast.show {
            opacity: 1;
            transform: translateX(0);
        }

        .custom-toast.fade-out {
            opacity: 0;
            transform: translateX(100%);
        }

        .custom-toast-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .custom-toast-error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .custom-toast-warning {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }

        .custom-toast-info {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
        }

        .custom-toast-content {
            display: flex;
            align-items: flex-start;
            padding: 16px 20px;
            gap: 12px;
            position: relative;
        }

        .custom-toast-icon {
            flex-shrink: 0;
            font-size: 20px;
            margin-top: 2px;
            opacity: 0.9;
        }

        .custom-toast-message {
            flex: 1;
            font-size: 14px;
            line-height: 1.4;
            font-weight: 500;
            word-wrap: break-word;
            margin-right: 8px;
        }

        .custom-toast-close {
            flex-shrink: 0;
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.2s ease;
            font-size: 16px;
            opacity: 0.8;
            margin-top: -2px;
        }

        .custom-toast-close:hover {
            opacity: 1;
            background: rgba(255, 255, 255, 0.2);
        }

        .custom-toast-progress {
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .custom-toast-progress::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background: rgba(255, 255, 255, 0.8);
            animation: progressBar 4s linear forwards;
        }

        @keyframes progressBar {
            0% {
                width: 100%;
                transform: translateX(0);
            }

            100% {
                width: 0;
                transform: translateX(-100%);
            }
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .custom-toast {
                left: 10px;
                right: 10px;
                min-width: auto;
                max-width: none;
            }

            .custom-toast-content {
                padding: 14px 16px;
                gap: 10px;
            }

            .custom-toast-message {
                font-size: 13px;
            }
        }

        /* Multiple toasts stacking */
        .custom-toast:nth-child(2) {
            top: 90px;
        }

        .custom-toast:nth-child(3) {
            top: 160px;
        }

        .custom-toast:nth-child(4) {
            top: 230px;
        }

        /* Hover effect */
        .custom-toast:hover {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2), 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        /* Assistants List Styling */
        #assistantsList {
            margin: 20px 0;
            min-height: 60px;
        }

        .assistants-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 300px;
            overflow-y: auto;
            padding: 4px;
        }

        .assistant-item {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        }

        .assistant-item:hover {
            background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
            border-color: #94a3b8;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(0, 0, 0, 0.06);
            transform: translateY(-1px);
        }

        .assistant-item:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
        }

        .assistant-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }

        .assistant-avatar i {
            font-size: 20px;
            color: white;
        }

        .assistant-info {
            flex: 1;
            min-width: 0;
        }

        .assistant-name {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #1e293b;
            line-height: 1.2;
            margin-bottom: 2px;
            word-break: break-word;
        }

        .assistant-role {
            display: block;
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .assistant-remove-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            flex-shrink: 0;
            margin-left: 8px;
        }

        .assistant-remove-btn:hover {
            background: #ef4444;
            color: white;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .assistant-remove-btn:active {
            transform: scale(0.95);
        }

        .assistant-remove-btn i {
            font-size: 16px;
            font-weight: bold;
        }

        .assistants-empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
            color: #94a3b8;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 2px dashed #e2e8f0;
            border-radius: 12px;
            margin: 20px 0;
        }

        .assistants-empty-state i {
            font-size: 48px;
            margin-bottom: 12px;
            opacity: 0.6;
        }

        .assistants-empty-state span {
            font-size: 14px;
            font-weight: 500;
        }

        /* Custom scrollbar for assistants container */
        .assistants-container::-webkit-scrollbar {
            width: 6px;
        }

        .assistants-container::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        .assistants-container::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        .assistants-container::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Responsive design */
        @media (max-width: 576px) {
            .assistant-item {
                padding: 10px 12px;
            }

            .assistant-avatar {
                width: 36px;
                height: 36px;
                margin-right: 10px;
            }

            .assistant-avatar i {
                font-size: 18px;
            }

            .assistant-name {
                font-size: 13px;
            }

            .assistant-role {
                font-size: 11px;
            }

            .assistant-remove-btn {
                width: 28px;
                height: 28px;
                margin-left: 6px;
            }

            .assistant-remove-btn i {
                font-size: 14px;
            }
        }

        /* Animation for new assistants */
        @keyframes assistantSlideIn {
            0% {
                opacity: 0;
                transform: translateX(-20px);
            }

            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .assistant-item {
            animation: assistantSlideIn 0.3s ease-out;
        }

        .assistant-item:nth-child(1) {
            animation-delay: 0.05s;
        }

        .assistant-item:nth-child(2) {
            animation-delay: 0.1s;
        }

        .assistant-item:nth-child(3) {
            animation-delay: 0.15s;
        }

        .assistant-item:nth-child(4) {
            animation-delay: 0.2s;
        }

        .assistant-item:nth-child(5) {
            animation-delay: 0.25s;
        }

        .search-input-container {
            position: relative;
            margin-bottom: 10px;
        }

        .search-input-container input {
            padding-left: 35px; /* space for icon */
        }

        .search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            pointer-events: none;
        }

        .search-container {
    position: relative;
}

.search-input {
    padding-left: 35px; /* space for the icon */
}

.search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    pointer-events: none;
}

    .select2-container--bootstrap-5 .select2-dropdown .select2-results__options:not(.select2-results__options--nested){
        max-height : 11rem!important;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-search .select2-search__field{
        height: 2rem!important;
        padding: 3px 10px !important; 
    }
    </style>

    <!-- Loading Overlay -->
    <div id="pageLoadingOverlay">
        <div class="loading-content">
            <div class="spinner-border text-light" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-white">Loading conversations...</p>
            <p class="text-white-50 small">Please wait, this may take a few seconds</p>
        </div>
    </div>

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
                        <small class="text-white-50 d-block" style="font-size: 10px;">Chatwoot (System Account)</small>
                        @if($chatwootAuth)
                            <strong class="text-white"
                                style="font-size: 11px;">{{ $chatwootAuth->chatwoot_user_name ?? $chatwootAuth->chatwoot_email }}</strong>
                        @else
                            <strong class="text-white" style="font-size: 11px;">Not Authenticated</strong>
                        @endif
                    </div>
                </div>
            </div>
            {{-- Logout button removed - System-level authentication doesn't require individual logout --}}
            {{--
            <form action="{{ route('chatwoot.logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light" title="Logout from Chatwoot">
                    <i class="mdi mdi-logout me-0 "></i>
                </button>
            </form>
            --}}
        </div>

        <!-- Channel Tabs -->
        <div class="channel-tabs-container">
            <div class="channel-filter-dropdown">
                <button class="btn btn-sm btn-outline-secondary channel-filter-btn" id="channelFilterBtn"
                    title="Filter Channels">
                    <i class="mdi mdi-filter-menu"></i>
                </button>
                <div class="channel-filter-dropdown-menu" id="channelFilterDropdown" style="display: none;">
                    <div class="dropdown-header">
                        <h6>Filter Channels</h6>
                        <button class="btn-close-dropdown" id="closeChannelFilter">
                            <i class="mdi mdi-close"></i>
                        </button>
                    </div>
                    <div class="dropdown-content" id="channelFilterContent">
                        <!-- Companies and channels will be populated here -->
                    </div>
                </div>
            </div>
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
                            <input type="text" class="form-control search-input" placeholder="Search conversations..."
                                id="searchConversations" autocomplete="off">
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
                            <button type="button" class="btn-more btn btn-primary btn-sm" data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <i class="mdi mdi-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end global-ai-dropdown">
                                <li>
                                    <div class="dropdown-item d-flex align-items-center justify-content-between">
                                        <label class="form-check-label mb-0" for="globalAiToggle">
                                            <i class="mdi mdi-robot me-1"></i> Global AI
                                        </label>
                                        <div class="form-check form-switch my-0">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                id="globalAiToggle">
                                        </div>

                                    </div>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="#" id="syncConversationsBtn"
                                        onclick="syncConversations(); return false;">
                                        <i class="mdi mdi-sync me-1"></i> Sync Conversations
                                    </a>
                                </li>

                                <!-- <li>
                                    <a class="dropdown-item" href="#" id="createGroupBtn"
                                        onclick="createGroup(); return false;">
                                        <i class="mdi mdi-account-group me-1"></i> Create Group
                                    </a>
                                </li> -->
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="conversation-tabs mb-2 position-relative">
                    <ul class="nav nav-tabs" id="filterTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="mine-tab" data-bs-toggle="tab" data-bs-target="#mine"
                                type="button" role="tab" aria-controls="mine" aria-selected="true">
                                Mine <span class="conversation-count mine-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="favorites-tab" data-bs-toggle="tab" data-bs-target="#favorites"
                                type="button" role="tab" aria-controls="favorites" aria-selected="false">
                                Favorites <span class="conversation-count favorites-count">0</span>
                            </button>
                        </li>
                        <!-- NEW: Owned filter -->
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="owned-tab" data-bs-toggle="tab" data-bs-target="#owned"
                                type="button" role="tab" aria-controls="owned" aria-selected="false">
                                Owned <span class="conversation-count owned-count">0</span>
                            </button>
                        </li>
                        <!-- NEW: Assisting filter -->
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="assisting-tab" data-bs-toggle="tab" data-bs-target="#assisting"
                                type="button" role="tab" aria-controls="assisting" aria-selected="false">
                                Assisting <span class="conversation-count assisting-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="unassigned-tab" data-bs-toggle="tab" data-bs-target="#unassigned"
                                type="button" role="tab" aria-controls="unassigned" aria-selected="false">
                                Unassigned <span class="conversation-count unassigned-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="unread-tab" data-bs-toggle="tab" data-bs-target="#unread"
                                type="button" role="tab" aria-controls="unread" aria-selected="false">
                                Unread <span class="conversation-count unread-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="missed-tab" data-bs-toggle="tab" data-bs-target="#missed"
                                type="button" role="tab" aria-controls="missed" aria-selected="false">
                                Missed <span class="conversation-count missed-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="archived-tab" data-bs-toggle="tab" data-bs-target="#archived"
                                type="button" role="tab" aria-controls="archived" aria-selected="false">
                                Archived <span class="conversation-count archived-count">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button"
                                role="tab" aria-controls="all" aria-selected="false">
                                All <span class="conversation-count all-count">0</span>
                            </button>
                        </li>
                    </ul>

                </div>

                <!-- Bulk Actions Toolbar -->
                <div class="bulk-actions-toolbar" id="bulkActionsToolbar" style="display: none;">
                    <div class="bulk-actions-content">
                        <span class="bulk-actions-count" id="bulkActionsCount">0 selected</span>
                        <div class="bulk-actions-buttons">
                            <button class="btn btn-sm btn-warning" id="bulkArchiveBtn" onclick="handleBulkArchive()"
                                title="Archive selected">
                                <i class="mdi mdi-archive"></i>
                                <span class="btn-text">Archive</span>
                            </button>
                            <button class="btn btn-sm btn-success" id="bulkUnarchiveBtn" onclick="handleBulkUnarchive()"
                                style="display: none;" title="Unarchive selected">
                                <i class="mdi mdi-archive-arrow-up"></i>
                                <span class="btn-text">Unarchive</span>
                            </button>
                            <button class="btn btn-sm btn-info" id="bulkAssignTagsBtn" onclick="handleBulkAssignTags()"
                                title="Assign tags">
                                <i class="mdi mdi-tag"></i>
                                <span class="btn-text">Tags</span>
                            </button>
                            <button class="btn btn-sm btn-info" id="bulkAssignLabelsBtn" onclick="handleBulkAssignLabels()"
                                title="Assign labels">
                                <i class="mdi mdi-label"></i>
                                <span class="btn-text">Labels</span>
                            </button>
                            <button class="btn btn-sm btn-primary" id="bulkMarkReadBtn" onclick="handleBulkMarkAsRead()"
                                title="Mark as read">
                                <i class="mdi mdi-email-open"></i>
                                <span class="btn-text">Mark Read</span>
                            </button>
                            <button class="btn btn-sm btn-light" onclick="clearBulkSelection()" title="Clear selection">
                                <i class="mdi mdi-close"></i>
                                <span class="btn-text">Cancel</span>
                            </button>
                        </div>
                    </div>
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
                            <small class="contact-channel text-muted" id="contactChannel"></small>
                            <small class="contact-phone-email" id="contactPhoneEmail"></small>
                            {{-- <small class="contact-status" id="contactStatus">Online</small> --}}
                        </div>
                    </div>

                    <div class="chat-actions">
                        <!-- Search Match Navigation -->
                        <div id="searchMatchNav" class="search-match-nav" style="display: none;">
                            <span id="searchMatchText" class="search-match-text">0 of 0</span>
                            <button class="btn-icon" id="searchMatchPrev" title="Previous match (Up)" onclick="window.conversationChat.prevSearchMatch()">
                                <i class="mdi mdi-chevron-up"></i>
                            </button>
                            <button class="btn-icon" id="searchMatchNext" title="Next match (Down)" onclick="window.conversationChat.nextSearchMatch()">
                                <i class="mdi mdi-chevron-down"></i>
                            </button>
                            <div class="divider"></div>
                            <button class="btn-icon" id="searchMatchClose" title="Clear search" onclick="window.conversationChat.closeSearchMatchNav()">
                                <i class="mdi mdi-close"></i>
                            </button>
                        </div>

                        <!-- Single Conversation Search Input -->
                        <div class="conversation-search-wrapper" style="display: flex; align-items: center; margin-right: 5px; position: relative;">
                            <div id="conversationSearchInputContainer">
                                <input type="text" id="conversationSearchInput" class="form-control form-control-sm" placeholder="Search in chat..." onkeypress="if(event.key === 'Enter') window.conversationChat.executeConversationSearch()">
                                <button class="btn btn-primary btn-sm" id="conversationSearchSubmitBtn" title="Search this conversation" onclick="window.conversationChat.executeConversationSearch()">
                                    <i class="mdi mdi-magnify"></i>
                                </button>
                            </div>
                            <button class="btn btn-light btn-sm" id="toggleConversationSearchBtn" title="Search this conversation" onclick="window.conversationChat.toggleConversationSearch()">
                                <i class="mdi mdi-magnify"></i>
                            </button>
                        </div>

                        <button class="btn btn-info btn-sm " id="conversationInfoBtn" title="Conversation Info">
                            <i class="mdi mdi-information"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-primary" id="groupInfoBtn" title="Group Info"
                            style="display: none;">
                            <i class="mdi mdi-account-group"></i>
                        </button>
                        <!-- <button class="btn btn-primary btn-sm d-md-block d-none" id="aiSummaryBtn" title="AI Summary">
                            <i class="mdi mdi-brain"></i>
                            <span>AI Summary</span>
                        </button> -->
                        <button class="btn btn-primary btn-sm" id="assignToMeBtn"
                            title="Assign to Me" style="display: none;">
                            <i class="mdi mdi-account-plus"></i>
                            <!-- <span>Assign to Me</span> -->
                        </button>
                        <button class="btn btn-warning btn-sm" id="unarchiveBtn" title="Unarchive Conversation"
                            style="display: none;"
                            onclick="unarchiveConversation(window.conversationChat.activeConversation)">
                            <i class="mdi mdi-archive-arrow-up"></i>
                            <span>Unarchive</span>
                        </button>

                        <!-- <div class="btn-group">
                            <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown"
                                aria-expanded="false">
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
                                <li>
                                    <button class="btn btn-primary btn-sm d-md-none" id="assignToMeBtnMobile"
                                        style="display: none;"
                                        title="Assign to Me" onclick="window.conversationChat.assignConversationToMe()">
                                        <i class="mdi mdi-account-plus"></i>
                                        Assign to Me
                                    </button>
                                </li>
                                <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.3);"></li>
                                <li>
                                    <button class="btn btn-primary btn-sm d-md-none" id="conversationInfoBtn" title="Conversation Info">
                                        <i class="mdi mdi-information"></i>
                                       <span> Conversation Info</span>
                                    </button>
                                </li>
                                <li>
                                    <button class="btn btn-primary btn-sm d-md-none" id="aiSummaryBtn" title="AI Summary">
                                        <i class="mdi mdi-brain"></i>
                                        <span>AI Summary</span>
                                    </button>
                                </li>

                            </ul>
                        </div>  -->

                         <!-- <li><hr class="dropdown-divider" style="border-color: rgba(255,255,255,0.3);"></li>
                            <li>
                                <div class="form-check ms-2">
                                    <input class="form-check-input" type="checkbox" id="notificationToggle" checked>
                                    <label class="form-check-label" for="notificationToggle">
                                        <i class="mdi mdi-bell"></i> Notifications
                                    </label>
                                </div>
                            </li> -->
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


                <!-- Single Conversation Search Results -->
                <div class="messages-container d-none" id="conversationSearchResults" style="background: #f8f9fa;">
                    <div class="search-results-header" style="padding: 10px; border-bottom: 1px solid #ddd; display: flex; justify-content: space-between; align-items: center; background: #fff; position: sticky; top: 0; z-index: 10;">
                        <span id="conversationSearchQueryDisplay"><strong>Search Results</strong></span>
                        <button class="btn btn-sm btn-light" onclick="window.conversationChat.closeConversationSearch()">
                            <i class="mdi mdi-close"></i> Close
                        </button>
                    </div>
                    <div class="search-results-list" id="conversationSearchResultsList" style="padding: 15px; overflow-y: auto; height: calc(100% - 45px);">
                        <!-- Results injected here -->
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
                            <span id="windowStatusText">You can send messages freely within 24 hours of the last customer
                                message.</span>
                        </div>
                        <button class="btn btn-sm btn-light" id="sendTemplateBtn" style="display: none;"
                            onclick="openWhatsAppTemplateModal()">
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
                        {{-- <textarea class="form-control message-input" placeholder="Type a message..." id="messageInput"
                            rows="2" style="resize: none; overflow-y: auto;"></textarea>
                        <button class="btn send-btn" id="sendButton" title="Send as User">
                            <i class="fa fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>
                </div> --}}

                <!-- Telegram Deleted Group Indicator -->
                <div class="telegram-deleted-indicator" id="telegramDeletedIndicator" style="display: none;">
                    <div class="alert alert-warning mb-0 d-flex align-items-center">
                        <i class="mdi mdi-telegram me-2" style="font-size: 20px;"></i>
                        <span id="telegramDeletedNoticeText"><strong>Telegram notice:</strong> This group was deleted from the Telegram app.</span>
                    </div>
                </div>

                <!-- Read Only Indicator (shown when user can view but not send messages) -->
                <div class="read-only-indicator" id="readOnlyIndicator" style="display: none;">
                    <div class="alert alert-info mb-0 d-flex align-items-center">
                        <i class="mdi mdi-eye me-2"></i>
                        <span><strong>View Only Mode:</strong> You can view this conversation but your role doesn't have
                            permission to send messages.</span>
                    </div>
                </div>

                <!-- Group Left / Removed Indicator (shown when org number is no longer in group) -->
                <div class="group-left-indicator" id="groupLeftIndicator" style="display: none;">
                    <div class="alert alert-warning mb-0 d-flex align-items-center">
                        <i class="mdi mdi-account-remove me-2" style="font-size: 20px;"></i>
                        <span><strong>Cannot send messages:</strong> Your number is no longer a member of this group.
                            Messages cannot be sent or received.</span>
                    </div>
                </div>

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
                        <!-- Content will be populated by showAllFilePreviews() -->
                    </div>

                    <!-- Main Input Container -->
                    <div class="input-container">
                        <!-- Hidden File Input -->
                        <input type="file" id="fileInput" style="display: none;"
                            multiple
                            onchange="handleFileSelect(event)">

                        <!-- Three-dot Menu (Mobile Only) -->
                        <div class="btn-group dropup mobile-only-menu">
                            <button class="btn btn-icon" type="button" data-bs-toggle="dropdown" data-bs-auto-close="true"
                                data-bs-display="static" aria-expanded="false" title="More options">
                                <i class="mdi mdi-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="event.preventDefault(); document.getElementById('fileInput').click();">
                                        <i class="mdi mdi-paperclip me-2"></i> Attach File
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li class="dropdown-header">Text Formatting</li>
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="event.preventDefault(); applyTextFormatting('bold');">
                                        <i class="mdi mdi-format-bold me-2"></i> Bold
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="#"
                                        onclick="event.preventDefault(); applyTextFormatting('italic');">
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
                        <button class="btn btn-icon format-toggle-btn desktop-only-btn" title="Text formatting"
                            type="button" onclick="toggleFormattingToolbar()">
                            <i class="mdi mdi-format-text"></i>
                        </button>

                        <!-- Quill Rich Text Editor Container -->
                        <div id="quillEditorContainer" style="flex: 1; position: relative;">
                            <!-- @mention dropdown (shown when typing @ in group chats) -->
                            <div id="mentionDropdown" class="mention-dropdown" style="display: none;">
                                <div class="mention-dropdown-list" id="mentionDropdownList"></div>
                            </div>
                            <!-- Reply Preview Container -->
                            <div id="replyPreview" class="reply-preview" style="display: none;">
                                <div class="reply-preview-content">
                                    <div class="reply-preview-sender" id="replyPreviewSender"></div>
                                    <div class="reply-preview-text" id="replyPreviewText"></div>
                                </div>
                                <button type="button" class="reply-preview-close" onclick="window.conversationChat.cancelReply()">
                                    <i class="mdi mdi-close"></i>
                                </button>
                            </div>
                            <div id="messageInput"></div>
                            <div class="character-counter" id="characterCounter">
                                <span id="charCount">0</span> / 15000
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
                <button type="button" class="btn btn-primary" id="confirmAssignBtn"
                    onclick="confirmAssignAgent()">Assign</button>
            </div>
        </div>
    </div>

    <!-- Conversation Info Modal -->
    <div class="conversation-info-modal" id="conversationInfoModal">
        <div class="conversation-info-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">Conversation Info</h5>
                <button type="button" class="btn-close" onclick="closeConversationInfoModal()"></button>
            </div>
            <div class="text-center">
                <button type="button" class="btn btn-primary btn-lg" id="copyConversationLinkBtn"
                    onclick="copyConversationLinkFromModal()">
                    <i class="mdi mdi-link-variant me-2"></i>
                    COPY LINK
                </button>
            </div>
        </div>
    </div>

    <!-- Group Info Modal -->
    <div class="group-info-modal" id="groupInfoModal">
        <div class="group-info-content">
            <div class="group-info-header">
                <h5><i class="mdi mdi-account-group"></i> <span id="groupInfoTitle">Group Info</span></h5>
                <button type="button" class="btn-close" onclick="closeGroupInfoModal()"></button>
            </div>
            <div class="group-info-body">
                <div class="group-info-summary" id="groupInfoSummary">
                    <div class="summary-item">
                        <i class="mdi mdi-account-multiple"></i>
                        <span id="groupInfoMemberCount">Loading...</span>
                    </div>
                    <div class="summary-item">
                        <i class="mdi mdi-identifier"></i>
                        <span id="groupInfoGroupId" style="word-break: break-all;"></span>
                    </div>
                </div>

                <!-- Add Participant Form - Only shown if user is admin -->
                <div id="addGroupParticipantForm" class="add-participant-form" style="display: none; margin-bottom: 15px; padding: 15px; background-color: #f8f9fa; border-radius: 8px;">
                    <h6 style="margin-bottom: 12px;"><i class="mdi mdi-account-plus"></i> Add Participant</h6>

                    <!-- Search Input -->
                    <div class="search-input-container">
                        <input type="text" class="form-control" id="gp_memberSearchInput"
                            placeholder="Search by name or phone..." autocomplete="off">
                        <i class="mdi mdi-magnify search-icon"></i>
                    </div>

                    <!-- Manual phone entry (collapsible) -->
                    <div style="margin-bottom: 10px;">
                        <a href="javascript:void(0)" onclick="document.getElementById('gp_manualPhoneSection').style.display = document.getElementById('gp_manualPhoneSection').style.display === 'none' ? 'block' : 'none';" class="small text-primary">
                            <i class="mdi mdi-phone-plus"></i> Or enter phone number manually
                        </a>
                        <div id="gp_manualPhoneSection" style="display: none; margin-top: 8px;">
                            <div class="row g-2">
                                <div class="col-8">
                                    <input type="text" id="newParticipantPhone" class="form-control form-control-sm" placeholder="e.g., +91 9876543210" autocomplete="off">
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" onclick="gpAddManualPhone()">
                                        <i class="mdi mdi-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted mt-1 d-block">Enter mobile number with country code (e.g., +91 9876543210)</small>
                        </div>
                    </div>

                    <!-- Users List -->
                    <div class="users-list" id="gp_usersList" style="display: none;">
                        <!-- Users will be populated here dynamically -->
                    </div>

                    <!-- Selected Members Preview -->
                    <div class="selected-members-preview" id="gp_selectedMembersPreview" style="display: none;">
                        <div class="selected-members-title">Selected Participants (<span id="gp_selectedCount">0</span>)</div>
                        <div class="selected-members-list" id="gp_selectedMembersList"></div>
                    </div>

                    <!-- Add Selected Button -->
                    <button type="button" class="btn btn-primary w-100" id="gp_addSelectedBtn" onclick="handleAddParticipant()" disabled style="margin-top: 10px;">
                        <i class="mdi mdi-account-plus"></i> Add Selected Participants
                    </button>
                </div>

                <div id="groupInfoLoading" class="group-info-loading">
                    <i class="mdi mdi-loading mdi-spin mdi-24px me-2"></i> Loading participants...
                </div>

                <div id="groupInfoEmpty" class="group-info-empty" style="display: none;">
                    <i class="mdi mdi-account-off"></i>
                    <p>No participants found for this group.</p>
                </div>

                <div id="groupInfoParticipantsContainer" style="display: none;">
                    <div class="participant-section-title" id="groupInfoAdminSection" style="display: none;">
                        <i class="mdi mdi-shield-account"></i> Admins
                    </div>
                    <div class="participant-list" id="groupInfoAdminList"></div>

                    <div class="participant-section-title" id="groupInfoMemberSection" style="display: none;">
                        <i class="mdi mdi-account-multiple"></i> Members
                    </div>
                    <div class="participant-list" id="groupInfoMemberList"></div>

                    <div class="participant-section-title" id="groupInfoPendingSection" style="display: none;">
                        <i class="mdi mdi-account-clock"></i> Pending (Invited)
                    </div>
                    <div class="participant-list" id="groupInfoPendingList"></div>

                    <div class="participant-section-title" id="groupInfoInactiveSection" style="display: none;">
                        <i class="mdi mdi-account-off"></i> Left / Removed
                    </div>
                    <div class="participant-list" id="groupInfoInactiveList"></div>
                </div>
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

    <!-- NEW: Assignment Management Modal -->
    <div class="modal fade" id="assignmentManagementModal" tabindex="-1" aria-labelledby="assignmentManagementModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="assignmentManagementModalLabel">
                        <i class="mdi mdi-account-multiple"></i> Manage Conversation Assignment
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Current Assignments Section -->
                    <div class="mb-4">
                        <h6 class="text-muted mb-3"><i class="mdi mdi-information-outline"></i> Current Assignments</h6>
                        <div id="currentAssignmentsDisplay" class="p-3 bg-light rounded">
                            <div class="text-center text-muted">
                                <i class="mdi mdi-loading mdi-spin"></i> Loading...
                            </div>
                        </div>
                    </div>

                    <!-- Owner Management Section (Admin only) -->
                    <div class="mb-4" id="ownerManagementSection" style="display: none;">
                        <h6 class="text-muted mb-3"><i class="mdi mdi-account-star"></i> Owner Management</h6>
                        <div class="input-group">
                            <select class="form-select select2" id="ownerSelect">
                                <option value="">Select owner...</option>
                            </select>
                            <button class="btn btn-primary px-4" id="assignOwnerBtn" type="button">
                                <i class="mdi mdi-check"></i> Assign Owner
                            </button>
                        </div>
                        <small class="text-muted">Assign or change the primary owner of this conversation</small>
                    </div>

                    <!-- Ownership Transfer Section (Admin only) -->
                    <div class="mb-4" id="ownershipTransferSection" style="display: none;">
                        <h6 class="text-muted mb-3"><i class="mdi mdi-swap-horizontal"></i> Transfer Ownership</h6>
                        <div class="input-group mb-2">
                            <select class="form-select select2" id="newOwnerSelect">
                                <option value="">Select new owner...</option>
                            </select>
                            <button class="btn btn-warning" id="transferOwnershipBtn" type="button">
                                <i class="mdi mdi-swap-horizontal"></i> Transfer
                            </button>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="keepOldOwnerAsAssistant" checked>
                            <label class="form-check-label" for="keepOldOwnerAsAssistant">
                                Keep current owner as assistant
                            </label>
                        </div>
                        <small class="text-muted">Transfer ownership to another agent</small>
                    </div>

                    <!-- Assistant Management Section -->
                    <div class="mb-3" id="assistantManagementSection" style="display: none;">
                        <h6 class="text-muted mb-3"><i class="mdi mdi-account-multiple-plus"></i> Assistant Management</h6>
                        <div class="input-group mb-3">
                            <select class="form-select select2" id="assistantSelect">
                                <option value="">Select assistant...</option>
                            </select>
                            <button class="btn btn-success px-4" id="addAssistantBtn" type="button">
                                <i class="mdi mdi-plus"></i> Add Assistant
                            </button>
                        </div>

                        <!-- Current Assistants List -->
                        <div id="assistantsList" class="mb-2">
                            <!-- Assistants will be listed here -->
                        </div>
                        <small class="text-muted">Add or remove assistants to help manage this conversation</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Message Confirmation Modal -->
    <div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-labelledby="deleteMessageModalLabel"
        aria-hidden="true" data-message-id="">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteMessageModalLabel">
                        <i class="mdi mdi-alert"></i> Delete Message?
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Are you sure you want to delete this message?</p>
                    <div class="alert alert-warning d-flex align-items-start" role="alert">
                        <i class="mdi mdi-alert-outline me-2" style="font-size: 20px;"></i>
                        <div>
                            <strong>Please note:</strong> The message will only be deleted on your end (CRM) and will still
                            be visible to the client on their device.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteMessageBtn">
                        <i class="mdi mdi-delete"></i> Delete Message
                    </button>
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
                <strong>Note:</strong> Only one tag can be assigned per conversation. Selecting a new tag will replace the
                current one.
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
                <button type="button" class="btn btn-primary" id="confirmAssignTagsBtn" onclick="confirmAssignTags()">Assign
                    Tag</button>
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
                <strong>Note:</strong> Labels are for filtering only and don't affect AI responses. You can assign multiple
                labels to a conversation.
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
                <button type="button" class="btn btn-primary" id="confirmAssignLabelsBtn"
                    onclick="confirmAssignLabels()">Assign Selected</button>
            </div>
        </div>
    </div>

    <!-- Create Group Modal -->
    <div class="create-group-modal" id="createGroupModal">
        <div class="create-group-content">
            <div class="loading-overlay" id="createGroupLoading">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="mt-2">Creating group...</div>
                </div>
            </div>

            <div class="create-group-header">
                <h5 class="mb-0">
                    <i class="mdi mdi-account-group me-2"></i>Create New Group
                </h5>
                <button type="button" class="btn-close" onclick="closeCreateGroupModal()"></button>
            </div>

            <div class="create-group-body">
                <!-- Profile Image Upload -->
                <div class="profile-image-upload">
                    <div class="profile-image-preview" id="groupImagePreview" onclick="document.getElementById('groupImageInput').click()">
                        <i class="mdi mdi-account-group"></i>
                        <img id="groupImagePreviewImg" style="display: none;">
                    </div>
                    <input type="file" id="groupImageInput" accept="image/*" style="display: none;" onchange="handleGroupImageUpload(event)">
                    <div class="text-center">
                        <small class="text-muted">Click to upload group image</small>
                    </div>
                </div>

                <!-- Group Name -->
                <div class="form-group">
                    <label for="groupNameInput">Group Name *</label>
                    <input type="text" class="form-control" id="groupNameInput" placeholder="Enter group name">
                    <div class="invalid-feedback" id="groupNameError"></div>
                </div>

                <!-- Phone Number Search -->
                <div class="form-group">
                    <label for="memberSearchInput">Select Members</label>
                    <div class="search-input-container">
                        <input type="text" class="form-control" id="memberSearchInput" placeholder="Search by name or phone... (all users shown below)">
                        <i class="mdi mdi-magnify search-icon"></i>
                    </div>
                    <div class="invalid-feedback" id="memberSearchError"></div>

                    <!-- Users List (Dropdown for clients) -->
                    <div class="users-list" id="usersList" style="display: none;">
                        <!-- Users will be populated here dynamically -->
                    </div>
                </div>

                <!-- Selected Members Preview -->
                <div class="selected-members-preview" id="selectedMembersPreview" style="display: none;">
                    <div class="selected-members-title">Selected Members (<span id="selectedCount">0</span>)</div>
                    <div class="selected-members-list" id="selectedMembersList">
                        <!-- Selected members will be shown here -->
                    </div>
                </div>
            </div>

            <div class="create-group-footer">
                <button type="button" class="btn btn-secondary" onclick="closeCreateGroupModal()">Cancel</button>
                <button type="button" class="btn btn-create-group" id="createGroupBtnModal" onclick="confirmCreateGroup()">
                    <i class="mdi mdi-account-group"></i> Create Group
                </button>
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
                        <!-- Date Field Type Selector -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Filter by Date Field</label>
                            <select class="form-select form-select-sm" id="dateFieldType">
                                <option value="last_activity">Last Activity Date</option>
                                <option value="created">Conversation Created Date</option>
                                <option value="last_message">Last Message Date (Any)</option>
                                <option value="last_client_message">Last Client Message Date</option>
                                <option value="last_our_message">Last Our Message Date</option>
                            </select>
                            <small class="text-muted d-block mt-1">
                                <i class="mdi mdi-information-outline"></i>
                                <span id="dateFieldDescription">Filter by when the conversation was last active</span>
                            </small>
                        </div>

                        <hr class="my-2">

                        <!-- Date Range Options -->
                        <label class="form-label small fw-bold">Date Range</label>
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-all" value="all" checked>
                            <label for="date-all">All (No date filter)</label>
                        </div>
                        <div class="filter-option">
                            <input type="radio" name="dateFilter" id="date-today" value="today">
                            <label for="date-today">Today</label>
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
                            <input type="radio" name="dateFilter" id="date-30d" value="30d">
                            <label for="date-30d">Last 30 Days</label>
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
            <div class="filter-section" id="channelFilterSection">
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
                                <i class="fa fa-telegram"></i> Telegram
                            </label>
                        </div>
                        {{-- <div class="filter-option">
                            <input type="checkbox" id="channel-instagram" value="instagram">
                            <label for="channel-instagram">
                                <i class="mdi mdi-instagram"></i> Instagram
                            </label>
                        </div> --}}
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

        <div class="filter-sidebar-footer mb-4 mb-sm-auto">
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


    <script src="{{ asset('js/conversation-filters.js') }}?v={{ time() }}"></script>
@endsection

@push('scripts')
    <script>
        const canCreateTags = @json(auth()->check() && auth()->user()->can('create tags'));
        const canCreateLabels = @json(auth()->check() && auth()->user()->can('create labels'));
        /**
         * Format a WhatsApp ID/phone number for display.
         * Removes @c.us, @s.whatsapp.net, etc. and adds a + prefix.
         * @param {string} phone - The phone number to format
         * @returns {string} - Formatted phone number
         */
        function formatWhatsAppNumber(phone) {
            if (!phone) return '';
            if (typeof phone !== 'string') return phone;

            // If it's already formatted (starts with +), just return it
            if (phone.startsWith('+')) return phone;

            // Remove @c.us, @s.whatsapp.net, @g.us, @lid etc.
            let formatted = phone.split('@')[0];

            // If the result is all digits and at least 7 digits long, it's likely a phone number
            if (/^\d{7,}$/.test(formatted)) {
                return '+' + formatted;
            }

            // If it was a WhatsApp ID but not all digits (e.g. a group ID), return the part before @
            if (phone.includes('@')) return formatted;

            return phone;
        }

        const ATTACHMENT_STORAGE_KEY = 'conversation_attachment_drafts';
        const ATTACHMENT_STORAGE_LIMIT = 4 * 1024 * 1024; // Approx. 4MB serialized limit

        /**
         * Compress an image file using Canvas
         * @param {File} file - The image file to compress
         * @param {number} maxWidth - Maximum width (default: 1600)
         * @param {number} maxHeight - Maximum height (default: 1600)
         * @param {number} quality - Compression quality (0 to 1, default: 0.7)
         * @returns {Promise<File>} - Compressed file
         */
        async function compressImage(file, maxWidth = 1600, maxHeight = 1600, quality = 0.7) {
            if (!file.type.startsWith('image/') || file.type === 'image/gif') return file;
            if (file.size < 200 * 1024) return file;

            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = (event) => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        const canvas = document.createElement('canvas');
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > maxWidth) {
                                height *= maxWidth / width;
                                width = maxWidth;
                            }
                        } else {
                            if (height > maxHeight) {
                                width *= maxHeight / height;
                                height = maxHeight;
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob((blob) => {
                            if (blob) {
                                resolve(new File([blob], file.name, {
                                    type: file.type,
                                    lastModified: Date.now()
                                }));
                            } else {
                                resolve(file);
                            }
                        }, file.type, quality);
                    };
                    img.onerror = () => resolve(file);
                };
                reader.onerror = () => resolve(file);
            });
        }

        class ConversationChat {
            constructor() {
                this.currentChannel = null;
                this.activeConversation = null;
                this.activeConversationClientId = null; // Client ID of active conversation
                window.activeConversationId = null; // Expose to global notification system
                this.channels = [];
                this.allChannels = []; // Store all available channels
                this.visibleChannelIds = []; // IDs of channels visible based on filter
                this.conversations = [];
                this.allConversations = []; // Store all conversations for filtering
                this.currentFilter = 'mine'; // Current filter: mine, unassigned, all
                this.presenceChannel = null; // presence-conversation.{id}
                this.privateChannel = null; // private-conversation.{id}
                this.presenceChannelConversationId = null; // conversation id currently joined on presence channel
                this.privateChannelConversationId = null; // conversation id currently joined on private channel
                this.conversationListChannel = null; // General conversation list updates
                this.typingTimeout = null;
                this.isTyping = false;
                this.currentUserId = null; // Current user ID
                this.currentUserName = null; // Current user name (for CRM sender attribution)
                this.currentUserRole = null; // Current user role
                this.chatPermissions = null; // Chat permissions for permission-based checks
                this.targetConversationId = null; // Conversation to auto-select from URL
                this.drafts = this.loadDrafts(); // Load drafts from localStorage
                this.attachmentDrafts = this.loadAttachmentDrafts(); // Load attachment drafts
                this.draftSaveTimeout = null; // Debounce timer for draft saving
                this.isSwitchingConversation = false; // Prevent rapid conversation switching
                this.isSendingMessage = false; // Prevent duplicate sends
                this.hasMoreMessages = false; // Flag for older messages
                this.isLoadingMore = false; // Flag for "Load More" action
                this.currentMessages = []; // Store current messages in chronological order
                this.isGroupChat = false; // Whether the active conversation is a group chat
                this.orgPhone = null; // Organization phone for the active group chat
                this.orgIsMember = true; // Whether org phone is still a member of the group
                this.groupParticipantsMap = {}; // Phone → Name map for resolving @mentions in group chats
                this.groupParticipantsList = []; // Full participants list for @mention dropdown

                // Initialize Search Manager (handles all search functionality)
                this.searchManager = null; // Will be initialized after DOM is ready

                // Search Match Navigation properties
                this.searchMatches = [];
                this.currentSearchMatchIndex = -1;

                this.replyToMessageId = null; // ID of message being replied to
                this.isUserAtBottom = true; // Track if user is at the bottom of the chat

                this.init();
            }

            async init() {
                try {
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
                        // Update UI immediately to show 'All' tab as active
                        this.updateFilterTabUI('all');
                    }

                    // Load channels AFTER user data is loaded
                    await this.loadChannels();

                    // Initialize Search Manager (after DOM is ready and data is loaded)
                    if (window.ConversationSearchManager) {
                        this.searchManager = new ConversationSearchManager(this);
                    } else {
                        console.error('❌ ConversationSearchManager not loaded!');
                    }

                    this.bindDomEvents();
                    this.joinGeneralChannels();
                    this.loadGlobalAIState();
                    this.initializeFilters();
                    // No polling — real-time takes over
                } catch (error) {
                    console.error('Error during initialization:', error);
                } finally {
                    // // Hide loading overlay after everything is loaded
                    // const loadingOverlay = document.getElementById('pageLoadingOverlay');
                    // if (loadingOverlay) {
                    //     setTimeout(() => {
                    //         loadingOverlay.style.display = 'none';
                    //     }, 3000);
                    // }
                }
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
                            this.applyFilter(this.currentFilter);
                        });

                        window.conversationFilters.onClear(() => {
                            this.applyFilter(this.currentFilter);
                        });

                        // Bind section toggle click handlers
                        document.querySelectorAll('.filter-section-header').forEach(header => {
                            header.addEventListener('click', function () {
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

                        // Bind delete message confirmation button
                        document.getElementById('confirmDeleteMessageBtn')?.addEventListener('click', () => {
                            const modal = document.getElementById('deleteMessageModal');
                            const messageId = modal.dataset.messageId;
                            if (messageId && messageId !== 'undefined' && messageId !== 'null') {
                                const parsedId = parseInt(messageId);
                                if (!isNaN(parsedId) && parsedId > 0) {
                                    window.conversationChat.deleteMessage(parsedId);
                                } else {
                                    showNotification('Cannot delete this message - invalid ID', 'error');
                                }
                            } else {
                                showNotification('No message selected for deletion', 'error');
                            }
                        });

                        // Set initial channel filter visibility based on current channel
                        this.updateChannelFilterVisibility();

                    }
                }, 100);

                // Safety timeout
                setTimeout(() => clearInterval(initInterval), 5000);
            }

            getPinnedTimestamp(conversation) {
                if (!conversation) return 0;
                const pinnedAt = conversation.pinned_at || conversation.pinnedAt;
                const parsed = pinnedAt ? Date.parse(pinnedAt) : NaN;
                return Number.isNaN(parsed) ? 0 : parsed;
            }

            getActivityTimestamp(conversation) {
                if (!conversation) return 0;
                const fields = [
                    conversation.last_activity,
                    conversation.last_message_at,
                    conversation.updated_at,
                    conversation.created_at
                ];

                for (const value of fields) {
                    if (!value) continue;
                    const parsed = Date.parse(value);
                    if (!Number.isNaN(parsed)) {
                        return parsed;
                    }
                }

                return 0;
            }

            sortConversationArray(list = []) {
                if (!Array.isArray(list)) return [];

                return list.sort((a, b) => {
                    const aPinned = !!(a && a.is_pinned);
                    const bPinned = !!(b && b.is_pinned);

                    if (aPinned && !bPinned) return -1;
                    if (!aPinned && bPinned) return 1;

                    if (aPinned && bPinned) {
                        return this.getPinnedTimestamp(b) - this.getPinnedTimestamp(a);
                    }

                    const aFavorite = !!(a && a.is_favorite);
                    const bFavorite = !!(b && b.is_favorite);

                    if (aFavorite && !bFavorite) return -1;
                    if (!aFavorite && bFavorite) return 1;

                    return this.getActivityTimestamp(b) - this.getActivityTimestamp(a);
                });
            }

            sortAllConversations() {
                if (!Array.isArray(this.allConversations)) return;
                this.sortConversationArray(this.allConversations);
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


            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            renderSpecialMessageContent(message, fallbackContent) {
                const type = (message.content_type || message.metadata?.content_type_detail || '').toLowerCase();

                if (type === 'poll') {
                    const poll = message.metadata?.telegram_poll || null;
                    if (poll && typeof poll === 'object') {
                        return this.renderTelegramPollCard(poll);
                    }
                }

                return fallbackContent;
            }

            renderTelegramPollCard(poll) {
                const safeQuestion = this.escapeHtml(poll.question || 'Poll');
                const options = Array.isArray(poll.options) ? poll.options : [];

                let optionsHtml = '';
                options.forEach((option, index) => {
                    const optionText = this.escapeHtml(option?.text || `Option ${index + 1}`);
                    const voteCount = Number(option?.voter_count || 0);

                    optionsHtml += `
                        <div class="poll-option">
                            <span class="poll-option-label">${index + 1}. ${optionText}</span>
                            <span class="poll-option-count">${voteCount}</span>
                        </div>
                    `;
                });

                const pollType = (poll.type || 'regular') === 'quiz' ? 'Quiz' : 'Poll';
                const metaParts = [];
                metaParts.push((poll.is_anonymous ?? true) ? 'Anonymous' : 'Public');
                if (poll.allows_multiple_answers) metaParts.push('Multiple answers');
                if (poll.is_closed) metaParts.push('Closed');
                metaParts.push(`Votes: ${Number(poll.total_voter_count || 0)}`);

                return `
                    <div class="poll-card">
                        <div class="poll-title">${pollType}: ${safeQuestion}</div>
                        ${optionsHtml}
                        <div class="poll-meta">${metaParts.join(' • ')}</div>
                    </div>
                `;
            }

            isLikelyNumericName(name) {
                if (!name) return true;
                const trimmed = String(name).trim();
                if (!trimmed) return true;
                const compact = trimmed.replace(/[\s()+-]/g, '');
                return (/^\d+$/.test(trimmed) || (/^\d+$/.test(compact) && compact.length >= 6) ||
                    (/^\+?\d[\d\s()+-]+$/.test(trimmed) && compact.length >= 6));
            }

            getConversationDisplayName(conversation) {
                const contact = conversation?.contact || {};
                if (conversation?.is_group_chat) {
                    const groupCandidates = [
                        conversation.group_name,
                        conversation.contact_name,
                        conversation.contact_display_name,
                        contact.name,
                        contact.display_name
                    ];

                    for (const candidate of groupCandidates) {
                        if (candidate && !this.isLikelyNumericName(candidate)) {
                            return candidate;
                        }
                    }

                    return 'Group Chat';
                }

                const candidates = [
                    conversation?.contact_name,
                    contact.name,
                    contact.display_name,
                    conversation?.contact_display_name
                ];

                for (const candidate of candidates) {
                    if (candidate && !this.isLikelyNumericName(candidate)) {
                        return candidate;
                    }
                }

                return 'Unknown Contact';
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
                    const draftText = parseFormattedText(this.drafts[convId], true);
                    const truncatedDraft = draftText.length > 20 ? draftText.substring(0, 20) + '...' : draftText;
                    previewEl.innerHTML =
                        `<span style="color: #28a745; font-weight: 500;">Draft: </span>${truncatedDraft}`;
                } else if (conversation) {
                    previewEl.innerHTML = conversation.preview ? parseFormattedText(conversation.preview, conversation.has_formatting || false) : 'No messages yet';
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
                    } else {
                        // Editor is empty — explicitly clear any stale draft
                        this.clearDraft(this.activeConversation);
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
                        this.currentUserName = user.name || null;
                        this.currentUserRole = user.roles && user.roles.length > 0 ? user.roles[0].name : null;
                        // Store user data globally for authentication checks
                        window.userData = user;
                        // Store chat permissions for permission-based checks
                        this.chatPermissions = user.chat_permissions || {
                            can_view_all: false,
                            can_view_unassigned: false,
                            can_discuss: false,
                            can_assign: false,
                            can_transfer_ownership: false,
                            is_super_admin: false
                        };
                        this.syncFilterTabVisibility();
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

                        this.allChannels = data.channels; // Store all channels
                        await this.loadChannelPreferences(); // Load user preferences
                        this.renderChannelTabs();
                        // if (this.channels.length > 0) this.selectChannel(this.channels[0].id);
                        if (this.channels.length > 0) {
                            this.selectChannel(0)
                        } else {
                            const loadingOverlay = document.getElementById('pageLoadingOverlay');
                            if (loadingOverlay) loadingOverlay.style.display = 'none';
                        }

                    }
                } catch (e) {
                    const loadingOverlay = document.getElementById('pageLoadingOverlay');
                    if (loadingOverlay) loadingOverlay.style.display = 'none';
                    console.error(e);
                }
            }

            async loadChannelPreferences() {
                try {
                    const res = await fetch('/conversations/api/channel-preferences');
                    const data = await res.json();
                    if (data.success) {
                        // If no preferences saved, default to all channels visible
                        this.visibleChannelIds = data.visible_channel_ids || this.allChannels.map(c => c.id);
                    } else {
                        // Default to all visible
                        this.visibleChannelIds = this.allChannels.map(c => c.id);
                    }
                    // Apply filter to channels
                    this.channels = this.allChannels.filter(c => this.visibleChannelIds.includes(c.id));
                } catch (e) {
                    console.error('Error loading channel preferences:', e);
                    // Default to all visible
                    this.visibleChannelIds = this.allChannels.map(c => c.id);
                    this.channels = this.allChannels;
                }
            }

            async saveChannelPreferences() {
                try {
                    const res = await fetch('/conversations/api/channel-preferences', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            visible_channel_ids: this.visibleChannelIds
                        })
                    });
                    const data = await res.json();
                } catch (e) {
                    console.error('Error saving channel preferences:', e);
                }
            }

            async loadCompaniesWithChannels() {
                try {
                    const res = await fetch('/conversations/api/companies-with-channels');
                    const data = await res.json();
                    if (data.success) {
                        this.renderChannelFilterDropdown(data.companies, data.orphan_channels);
                    }
                } catch (e) {
                    console.error('Error loading companies:', e);
                }
            }

            renderChannelFilterDropdown(companies, orphanChannels) {
                const content = document.getElementById('channelFilterContent');
                let html = '';

                // Render companies with their channels
                companies.forEach(company => {
                    const allChannelsChecked = company.channels.every(ch => this.visibleChannelIds.includes(ch.id));

                    html += `
                                    <div class="company-section">
                                        <div class="company-header" data-company-id="${company.id}">
                                            <input type="checkbox" class="company-checkbox"
                                                   data-company-id="${company.id}"
                                                   ${allChannelsChecked ? 'checked' : ''}>
                                            <span class="company-name">${company.name}</span>
                                            <span class="text-muted" style="font-size: 11px;">(${company.channels.length})</span>
                                        </div>
                                        <div class="channels-list">
                                `;

                    company.channels.forEach(channel => {
                        const isChecked = this.visibleChannelIds.includes(channel.id);
                        html += `
                                        <div class="channel-item">
                                            <input type="checkbox" class="channel-checkbox"
                                                   data-channel-id="${channel.id}"
                                                   data-company-id="${company.id}"
                                                   ${isChecked ? 'checked' : ''}>
                                            <label class="channel-label">${channel.short_code || channel.name}</label>
                                            <i class="mdi ${this.getChannelIcon(channel.type)} channel-type-icon"></i>
                                        </div>
                                    `;
                    });

                    html += `
                                        </div>
                                    </div>
                                `;
                });

                // Render orphan channels (no company)
                if (orphanChannels && orphanChannels.length > 0) {
                    html += `
                                    <div class="company-section">
                                        <div class="company-header">
                                            <span class="company-name text-muted">Other Channels</span>
                                        </div>
                                        <div class="channels-list">
                                `;

                    orphanChannels.forEach(channel => {
                        const isChecked = this.visibleChannelIds.includes(channel.id);
                        html += `
                                        <div class="channel-item">
                                            <input type="checkbox" class="channel-checkbox"
                                                   data-channel-id="${channel.id}"
                                                   ${isChecked ? 'checked' : ''}>
                                            <label class="channel-label">${channel.short_code || channel.name}</label>
                                            <i class="mdi ${this.getChannelIcon(channel.type)} channel-type-icon"></i>
                                        </div>
                                    `;
                    });

                    html += `
                                        </div>
                                    </div>
                                `;
                }

                content.innerHTML = html;
                this.attachChannelFilterListeners();
            }

            getChannelIcon(type) {
                const icons = {
                    'whatsapp': 'mdi-whatsapp',
                    'telegram': 'mdi-telegram',
                    'email': 'mdi-email',
                    'facebook': 'mdi-facebook',
                    'sms': 'mdi-message-text'
                };
                return icons[type] || 'mdi-message-text';
            }

            attachChannelFilterListeners() {
                // Company checkbox toggle
                document.querySelectorAll('.company-checkbox').forEach(cb => {
                    cb.addEventListener('change', (e) => {
                        const companyId = e.target.dataset.companyId;
                        const isChecked = e.target.checked;

                        // Toggle all channels under this company
                        document.querySelectorAll(`[data-company-id="${companyId}"].channel-checkbox`).forEach(channelCb => {
                            channelCb.checked = isChecked;
                            this.toggleChannelVisibility(parseInt(channelCb.dataset.channelId), isChecked);
                        });

                        this.applyChannelFilter();
                    });
                });

                // Individual channel checkbox toggle
                document.querySelectorAll('.channel-checkbox').forEach(cb => {
                    cb.addEventListener('change', (e) => {
                        const channelId = parseInt(e.target.dataset.channelId);
                        const isChecked = e.target.checked;

                        this.toggleChannelVisibility(channelId, isChecked);

                        // Update company checkbox state
                        if (e.target.dataset.companyId) {
                            const companyId = e.target.dataset.companyId;
                            const allChannelsInCompany = document.querySelectorAll(`[data-company-id="${companyId}"].channel-checkbox`);
                            const allChecked = Array.from(allChannelsInCompany).every(cb => cb.checked);
                            const companyCheckbox = document.querySelector(`.company-checkbox[data-company-id="${companyId}"]`);
                            if (companyCheckbox) {
                                companyCheckbox.checked = allChecked;
                            }
                        }

                        this.applyChannelFilter();
                    });
                });
            }

            toggleChannelVisibility(channelId, isVisible) {
                if (isVisible) {
                    if (!this.visibleChannelIds.includes(channelId)) {
                        this.visibleChannelIds.push(channelId);
                    }
                } else {
                    this.visibleChannelIds = this.visibleChannelIds.filter(id => id !== channelId);
                }
            }

            applyChannelFilter() {
                // Filter channels based on visible IDs
                this.channels = this.allChannels.filter(c => this.visibleChannelIds.includes(c.id));
                this.renderChannelTabs();

                // Save preferences
                this.saveChannelPreferences();

                // If current channel is no longer visible, switch to "All" (channel 0)
                if (this.currentChannel && this.currentChannel !== 0 && !this.visibleChannelIds.includes(this.currentChannel)) {
                    this.selectChannel(0);
                }
            }

            renderChannelTabs() {
                const tabsContainer = document.getElementById('channelTabs');
                const chatInterface = document.querySelector('.chat-interface');
                const filterDropdown = document.querySelector('.channel-filter-dropdown');

                // Case 1: No channels at all (not configured in system for this user)
                if (this.allChannels.length === 0) {
                    if (this.currentUserRole === 'agent' || this.currentUserRole === 'admin') {
                        tabsContainer.innerHTML = `
                                    <div class="empty-state">
                                        <div class="empty-state-content">
                                            <i class="mdi mdi-message-outline mdi-48px text-muted mb-3"></i>
                                            <h5 class="text-muted">No channels available</h5>
                                            <p class="text-muted mb-3">You have not been assigned to any channels yet. Please contact your administrator for access.</p>
                                        </div>
                                    </div>`;
                    } else {
                        tabsContainer.innerHTML = `
                                        <div class="empty-state">
                                            <div class="empty-state-content">
                                                <i class="mdi mdi-message-outline mdi-48px text-muted mb-3"></i>
                                                <h5 class="text-muted">No channels available</h5>
                                                <p class="text-muted mb-3">No channels have been configured yet. Sync with Chatwoot to import channels and conversations.</p>
                                                <button class="btn btn-primary" onclick="syncChannelsAndConversations(event)">
                                                    <i class="mdi mdi-sync"></i> Sync Channels & Conversations
                                                </button>
                                            </div>
                                        </div>`;
                    }

                    if (chatInterface) chatInterface.style.display = 'none';
                    if (filterDropdown) filterDropdown.style.display = 'none';
                    return;
                }

                // Restore UI if it was hidden
                if (chatInterface && chatInterface.style.display === 'none') chatInterface.style.display = '';
                if (filterDropdown && filterDropdown.style.display === 'none') filterDropdown.style.display = '';

                // Case 2: Channels exist, but all are filtered out by the user
                // We continue to render the "All" tab below.
                // Clear existing tabs first to prevent duplication
                tabsContainer.innerHTML = '';

                // Add "All" channel tab first
                const allTabHtml = `
                                <div class="channel-tab ${this.currentChannel == 0 ? 'active' : ''}" data-channel-id="0" title="All Channels">
                                    <i class="channel-icon mdi mdi-inbox-multiple"></i>
                                    <span>All</span>
                                        ${this.channels.reduce((total, { count = 0 }) => total + count, 0) > 0 ? `<span class="channel-count text-dark">${this.channels.reduce((total, { count = 0 }) => total + count, 0)}</span>` : ''}
                                </div>
                            `;

                // Add other channel tabs
                const channelTabsHtml = this.channels.map(channel => `
                            <div class="channel-tab ${this.currentChannel == channel.id ? 'active' : ''}" data-channel-id="${channel.id}" title="${channel.name}">
                                <i class="channel-icon mdi ${channel.icon}"></i>
                                <span>${channel.short_code || channel.name}</span>
                                ${channel.count > 0 ? `<span class="channel-count text-dark">${channel.count}</span>` : ''}
                            </div>
                        `).join('');

                tabsContainer.innerHTML = allTabHtml + channelTabsHtml;
            }

            async selectChannel(channelId) {
                // check if channelId is already active and return if true
                if (this.currentChannel == channelId) {
                    return;
                }


                const previousConversationId = this.activeConversation;

                // Save current draft and clear timers (DRY helper)
                this.saveCurrentDraftAndClearPendingTimers();

                emptyMessageInput();
                document.querySelectorAll('.channel-tab').forEach(t => t.classList.remove('active'));
                document.querySelector(`.channel-tab[data-channel-id="${channelId}"]`)?.classList.add('active');

                // Clear active conversation when switching channels
                this.activeConversation = null;
                this.activeConversationClientId = null;
                this.isGroupChat = false;
                this.orgPhone = null;
                this.orgIsMember = true;
                this.groupParticipantsMap = {};
                this.groupParticipantsList = [];
                this.leaveRealtimeChannels();
                this.clearChatInterface();

                // ✅ FIX: Clear 24-hour window notification when switching channels
                const notification = document.getElementById('whatsappWindowNotification');
                if (notification) {
                    notification.style.display = 'none';
                }

                // Update previous conversation's preview to show draft
                if (previousConversationId) {
                    this.updateDraftIndicator(previousConversationId);
                }

                // Clear search when changing channels
                if (this.searchManager) {
                    this.searchManager.clearSearch();
                }

                this.currentChannel = channelId;

                // Update channel filter visibility based on current channel
                this.updateChannelFilterVisibility();

                await this.loadConversations(channelId);
            }

            /**
             * Update channel filter visibility based on current channel
             * Show channel filter only when viewing "All" channels (channelId === 0)
             * Hide it when viewing a specific channel
             */
            updateChannelFilterVisibility() {
                const channelFilterSection = document.getElementById('channelFilterSection');
                if (!channelFilterSection) {
                    console.warn('⚠️ Channel filter section not found');
                    return;
                }

                // Show channel filter only when on "All" channels (channelId === 0)
                // Hide it when on a specific channel
                if (this.currentChannel == 0) {
                    // Remove inline style to let CSS take over or set to empty string
                    channelFilterSection.style.display = 'block';
                } else {
                    channelFilterSection.style.display = 'none';

                    // Also clear any active channel filters when hiding
                    if (window.conversationFilters) {
                        const filterState = window.conversationFilters.getState();
                        if (filterState.channels && filterState.channels.length > 0) {
                            // Clear channel checkboxes
                            ['whatsapp', 'telegram', 'instagram', 'facebook'].forEach(channel => {
                                const checkbox = document.getElementById(`channel-${channel}`);
                                if (checkbox) checkbox.checked = false;
                            });
                            // Update filter state
                            window.conversationFilters.state.channels = [];
                            window.conversationFilters.updateBadge();
                            window.conversationFilters.updateActiveSummary();
                        }
                    }
                }
            }

            async loadConversations(channelId, filter = null) {
                emptyMessageInput();
                if ($(window).width() < 768) {
                    $(".conversations-sidebar").show();
                    $(".chat-messages-area").hide();
                } else {
                    $('#conversationsList').show();
                    $('.welcome-container').show();
                }

                const activeFilter = filter || this.currentFilter;
                const container = document.getElementById('conversationsContainer');

                // Show initial loading state
                container.innerHTML = '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading conversations...</div>';

                try {
                    // STAGE 1: Load FIRST 100 records instantly
                    const stage1Url = `/conversations/api/channel/${channelId}/conversations?filter=all&limit=100`;

                    const res1 = await fetch(stage1Url);
                    if (!res1.ok) throw new Error(`HTTP ${res1.status}`);

                    const data1 = await res1.json();

                    if (data1.success) {
                        this.allConversations = data1.conversations;
                        this.sortAllConversations();
                        this.applyFilter(activeFilter);

                        // If we got exactly 100, there's likely more to load in background
                        if (data1.conversations.length === 100) {
                            // Start Stage 2 (Recursive Chunked Loading)
                            setTimeout(() => {
                                this.loadRemainingConversations(channelId, 100);
                            }, 500);
                        }

                        // Auto-select conversation if needed
                        await this.autoSelectConversationFromURL();
                    } else {
                        container.innerHTML = `<div class="empty-state"><h6>Error</h6><p>${data1.error || 'Failed to load'}</p></div>`;
                    }
                } catch (e) {
                    console.error('❌ Error loading conversations:', e);
                    container.innerHTML = '<div class="empty-state"><h6>Error loading conversations</h6></div>';
                } finally {
                    const loadingOverlay = document.getElementById('pageLoadingOverlay');
                    if (loadingOverlay) loadingOverlay.style.display = 'none';
                }
            }

            /**
             * Load remaining conversations in chunks to avoid timeouts and UI freezing
             */
            async loadRemainingConversations(channelId, skip) {
                try {
                    const limit = 500; // Load in batches of 500
                    const url = `/conversations/api/channel/${channelId}/conversations?filter=all&skip=${skip}&limit=${limit}`;

                    const res = await fetch(url);
                    if (!res.ok) {
                        console.error(`❌ Background fetch failed: HTTP ${res.status}`);
                        return;
                    }

                    const data = await res.json();
                    if (data.success && data.conversations && data.conversations.length > 0) {

                        // Merge new records (avoiding duplicates)
                        const existingIds = new Set(this.allConversations.map(c => c.id));
                        const newRecords = data.conversations.filter(c => !existingIds.has(c.id));

                        if (newRecords.length > 0) {
                            this.allConversations = [...this.allConversations, ...newRecords];
                            this.sortAllConversations();
                            // Update UI silently
                            this.applyFilter(this.currentFilter);
                        }

                        // If we got a full batch, there might be more
                        if (data.conversations.length === limit) {
                            // Recursively call for next chunk
                            this.loadRemainingConversations(channelId, skip + limit);
                        }
                    } else if (data.success) {
                        console.log('✅ Background loader: No more records found.');
                    }
                } catch (err) {
                    console.error('❌ Background load chunk error:', err);
                }
            }

            /**
             * Apply filter to conversations on frontend (DRY method)
             */
            applyFilter(filter) {
                if (filter === 'unassigned' && !this.canViewUnassignedConversations()) {
                    filter = 'mine';
                    this.currentFilter = 'mine';
                    this.updateFilterTabUI('mine');
                }

                if (!this.allConversations || this.allConversations.length === 0) {
                    this.conversations = [];
                    this.updateFilterCounts(); // Update counts to 0 before returning
                    this.renderConversations();
                    return;
                }

                // Safety check: If filtering by 'mine' but currentUserId not loaded yet, show all
                if (filter === 'mine' && !this.currentUserId) {
                    this.conversations = [...this.allConversations];
                    this.renderConversations();
                    return;
                }

                // Filter conversations based on selected filter
                switch (filter) {
                    case 'mine':
                        //UPDATED: Show conversations where I'm owner or assistant
                        this.conversations = this.allConversations.filter(c =>
                            ((c.owner_id && c.owner_id === this.currentUserId) ||
                                (c.assistants && c.assistants.some(a => a.id === this.currentUserId))) &&
                            c.status !== 'archived'
                        );
                        break;

                    case 'favorites':
                        this.conversations = this.allConversations.filter(c =>
                            c.is_favorite && c.status !== 'archived'
                        );
                        break;

                    case 'owned':
                        // NEW: Show conversations where I'm the owner
                        this.conversations = this.allConversations.filter(c =>
                            c.owner_id && c.owner_id === this.currentUserId && c.status !== 'archived'
                        );
                        break;

                    case 'assisting':
                        // NEW: Show conversations where I'm an assistant
                        this.conversations = this.allConversations.filter(c =>
                            c.assistants && c.assistants.some(a => a.id === this.currentUserId) && c.status !== 'archived'
                        );
                        break;

                    case 'unassigned':
                        this.conversations = this.allConversations.filter(c =>
                            !c.owner_id &&
                            !(c.assistants && c.assistants.length > 0) &&
                            !c.assigned_agent_id &&
                            c.status !== 'archived'
                        );
                        break;

                    case 'unread':
                        this.conversations = this.allConversations.filter(c =>
                            c.unread_count > 0 && c.status !== 'archived'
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
                            return isMissed && c.status !== 'archived';
                        });
                        break;

                    case 'archived':
                        this.conversations = this.allConversations.filter(c =>
                            c.status === 'archived'
                        );
                        break;

                    case 'all':
                    default:
                        this.conversations = this.allConversations.filter(c =>
                            c.status !== 'archived'
                        );
                        break;
                }

                // Apply advanced filters if any are active
                if (window.conversationFilters) {
                    const filterState = window.conversationFilters.getState();
                    this.conversations = this.applyAdvancedFilters(this.conversations, filterState);
                }

                this.sortConversationArray(this.conversations);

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
                        // Check if owner or any assistant matches the filter
                        return (c.owner_id && filterState.agents.includes(c.owner_id)) ||
                            (c.assistants && c.assistants.some(a => filterState.agents.includes(a.id)));
                    });
                }

                // Filter by Date Range with Dynamic Date Field Selection
                // Skip filtering if 'all' is selected (no date filter)
                if (filterState.dateRange && filterState.dateRange !== 'all') {
                    const now = new Date();
                    const dateFieldType = filterState.dateFieldType || 'last_activity';

                    // Helper function to get the appropriate date field from conversation
                    const getDateField = (conversation) => {
                        switch (dateFieldType) {
                            case 'created':
                                return conversation.created_at;
                            case 'last_message':
                                return conversation.last_message_at || conversation.last_activity;
                            case 'last_client_message':
                                return conversation.last_incoming_message_at;
                            case 'last_our_message':
                                return conversation.last_outgoing_message_at;
                            case 'last_activity':
                            default:
                                return conversation.last_activity || conversation.last_message_at;
                        }
                    };

                    if (filterState.dateRange === 'today') {
                        const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                        filtered = filtered.filter(c => {
                            const dateValue = getDateField(c);
                            if (!dateValue) return false;
                            const dateObj = new Date(dateValue);
                            return dateObj >= todayStart;
                        });
                    } else if (filterState.dateRange === '24h') {
                        const last24h = new Date(now.getTime() - 24 * 60 * 60 * 1000);
                        filtered = filtered.filter(c => {
                            const dateValue = getDateField(c);
                            if (!dateValue) return false;
                            const dateObj = new Date(dateValue);
                            return dateObj >= last24h;
                        });
                    } else if (filterState.dateRange === '7d') {
                        const last7d = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                        filtered = filtered.filter(c => {
                            const dateValue = getDateField(c);
                            if (!dateValue) return false;
                            const dateObj = new Date(dateValue);
                            return dateObj >= last7d;
                        });
                    } else if (filterState.dateRange === '30d') {
                        const last30d = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);
                        filtered = filtered.filter(c => {
                            const dateValue = getDateField(c);
                            if (!dateValue) return false;
                            const dateObj = new Date(dateValue);
                            return dateObj >= last30d;
                        });
                    } else if (filterState.dateRange === 'custom') {
                        if (filterState.dateFrom && filterState.dateTo) {
                            const dateFrom = new Date(filterState.dateFrom);
                            const dateTo = new Date(filterState.dateTo);
                            dateTo.setHours(23, 59, 59, 999); // Include entire end date

                            filtered = filtered.filter(c => {
                                const dateValue = getDateField(c);
                                if (!dateValue) return false;
                                const dateObj = new Date(dateValue);
                                return dateObj >= dateFrom && dateObj <= dateTo;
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

                return filtered;
            }

            /**
             * Update filter counts for all tabs
             */
            updateFilterCounts() {
                if (!this.allConversations || this.allConversations.length === 0) {
                    document.querySelector('.mine-count').textContent = '0';
                    document.querySelector('.favorites-count').textContent = '0';
                    document.querySelector('.owned-count').textContent = '0'; // NEW
                    document.querySelector('.assisting-count').textContent = '0'; // NEW
                    document.querySelector('.unassigned-count').textContent = '0';
                    document.querySelector('.unread-count').textContent = '0';
                    document.querySelector('.missed-count').textContent = '0';
                    document.querySelector('.archived-count').textContent = '0';
                    document.querySelector('.all-count').textContent = '0';
                    return;
                }

                // Check if search is active
                const isSearchActive = this.searchManager && this.searchManager.isSearchActive();
                const searchMatchingIds = isSearchActive ? this.searchManager.getSearchMatchingIds() : [];

                // Filter conversations based on search
                let conversationsToCount = isSearchActive ?
                    this.allConversations.filter(c => searchMatchingIds.includes(c.id)) :
                    this.allConversations;

                // Apply advanced filters if any are active
                if (window.conversationFilters) {
                    const filterState = window.conversationFilters.getState();
                    conversationsToCount = this.applyAdvancedFilters(conversationsToCount, filterState);
                }

                // Count conversations for 'mine' filter (owner or assistant)
                const mineCount = conversationsToCount.filter(c =>
                    ((c.owner_id && c.owner_id === this.currentUserId) ||
                        (c.assistants && c.assistants.some(a => a.id === this.currentUserId))) &&
                    c.status !== 'archived'
                ).length;

                const favoritesCount = conversationsToCount.filter(c =>
                    c.is_favorite && c.status !== 'archived'
                ).length;

                // NEW: Count conversations for 'owned' filter (where I'm the owner)
                const ownedCount = conversationsToCount.filter(c =>
                    c.owner_id && c.owner_id === this.currentUserId && c.status !== 'archived'
                ).length;

                // NEW: Count conversations for 'assisting' filter (where I'm an assistant)
                const assistingCount = conversationsToCount.filter(c =>
                    c.assistants && c.assistants.some(a => a.id === this.currentUserId) && c.status !== 'archived'
                ).length;

                // Count conversations for 'unassigned' filter
                const unassignedCount = this.canViewUnassignedConversations()
                    ? conversationsToCount.filter(c =>
                        !c.assigned_agent_id && c.status !== 'archived'
                    ).length
                    : 0;

                // Count conversations for 'unread' filter
                const unreadCount = conversationsToCount.filter(c =>
                    c.unread_count > 0 && c.status !== 'archived'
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
                    return isOldEnough && lastMessageFromCustomer && c.status !== 'archived';
                }).length;

                // Count archived conversations
                const archivedCount = conversationsToCount.filter(c =>
                    c.status === 'archived'
                ).length;

                // Count all conversations (excluding archived)
                const allCount = conversationsToCount.filter(c =>
                    c.status !== 'archived'
                ).length;

                // Update the count badges in UI
                document.querySelector('.mine-count').textContent = mineCount;
                document.querySelector('.favorites-count').textContent = favoritesCount;
                document.querySelector('.owned-count').textContent = ownedCount; // NEW
                document.querySelector('.assisting-count').textContent = assistingCount; // NEW
                document.querySelector('.unassigned-count').textContent = unassignedCount;
                document.querySelector('.unread-count').textContent = unreadCount;
                document.querySelector('.missed-count').textContent = missedCount;
                document.querySelector('.archived-count').textContent = archivedCount;
                document.querySelector('.all-count').textContent = allCount;
            }

            renderConversations() {
                const container = document.getElementById('conversationsContainer');

                // Determine which conversations to render
                let conversationsToRender = this.conversations;

                // If there's an active search, apply BOTH search filter AND current filter
                const isSearchActive = this.searchManager && this.searchManager.isSearchActive();
                const searchMatchingIds = isSearchActive ? this.searchManager.getSearchMatchingIds() : [];

                if (isSearchActive) {
                    // When search is active, ALWAYS filter by search results (even if 0 results)
                    if (searchMatchingIds.length > 0) {
                        // First, get search results from ALL conversations
                        let searchResults = this.allConversations.filter(c =>
                            searchMatchingIds.includes(c.id)
                        );

                        // Apply advanced filters to search results
                        if (window.conversationFilters) {
                            const filterState = window.conversationFilters.getState();
                            searchResults = this.applyAdvancedFilters(searchResults, filterState);
                        }

                        // Then apply the current filter to the search results
                        if (this.currentFilter === 'all') {
                            // For "All" tab, show all search results (excluding archived)
                            conversationsToRender = searchResults.filter(c =>
                                c.status !== 'archived'
                            );
                        } else if (this.currentFilter === 'mine') {
                            // For "Mine" tab, show only search results assigned to current user (owner or assistant)
                            conversationsToRender = searchResults.filter(c =>
                                ((c.owner_id && c.owner_id === this.currentUserId) ||
                                    (c.assistants && c.assistants.some(a => a.id === this.currentUserId))) &&
                                c.status !== 'archived'
                            );
                        } else if (this.currentFilter === 'favorites') {
                            // For "Favorites" tab, show only favorited search results
                            conversationsToRender = searchResults.filter(c =>
                                c.is_favorite && c.status !== 'archived'
                            );
                        } else if (this.currentFilter === 'unassigned') {
                            // For "Unassigned" tab, show only unassigned search results
                            conversationsToRender = searchResults.filter(c =>
                                !c.owner_id && (!c.assistants || c.assistants.length === 0) && c.status !== 'archived'
                            );
                        } else if (this.currentFilter === 'unread') {
                            // For "Unread" tab, show only unread search results
                            conversationsToRender = searchResults.filter(c =>
                                c.unread_count > 0 && c.status !== 'archived'
                            );
                        } else if (this.currentFilter === 'missed') {
                            // For "Missed" tab, show only missed search results
                            conversationsToRender = searchResults.filter(c => {
                                const messageTime = c.last_message_at || c.last_activity;
                                if (!messageTime) return false;
                                const now = new Date();
                                const lastMessageTime = new Date(messageTime);
                                const diffMinutes = (now - lastMessageTime) / 1000 / 60;
                                const isOldEnough = diffMinutes >= 30;
                                const lastMessageFromCustomer = c.last_message_type === 'incoming';
                                return isOldEnough && lastMessageFromCustomer && c.status !== 'archived';
                            });
                        } else if (this.currentFilter === 'archived') {
                            // For "Archived" tab, show only archived search results
                            conversationsToRender = searchResults.filter(c =>
                                c.status === 'archived'
                            );
                        }

                    } else {
                        // Search is active but returned 0 results - show empty array
                        conversationsToRender = [];
                    }
                }

                if (conversationsToRender.length === 0) {
                    // IMPORTANT: Preserve search indicator before wiping container
                    // When search is active, we need to keep showing "X results for 'query'"
                    const existingIndicator = container.querySelector('.search-status-indicator');
                    const indicatorHTML = existingIndicator ? existingIndicator.outerHTML : '';

                    const filterText = this.currentFilter === 'mine' ? 'assigned to you' :
                        this.currentFilter === 'favorites' ? 'marked as favorites' :
                        this.currentFilter === 'unassigned' ? 'unassigned' :
                            this.currentFilter === 'unread' ? 'with unread messages' :
                                this.currentFilter === 'missed' ? 'where customers are waiting for reply (30+ minutes)' :
                                    'in this channel';
                    container.innerHTML = `
                                <div class="empty-state">
                                    <i class="mdi mdi-message-outline"></i>
                                    <h6>No conversations</h6>
                                    <p>No conversations ${isSearchActive ? 'match your search' : filterText}</p>
                                </div>`;

                    // IMPORTANT: Restore the search indicator at the top
                    // This ensures "X results for 'query'" stays visible even when current tab has 0 results
                    if (indicatorHTML && isSearchActive) {
                        container.insertAdjacentHTML('afterbegin', indicatorHTML);
                    }

                    return;
                }

                // Check permissions for menu items (use permission-based checks instead of role)
                const canAssign = this.chatPermissions?.can_assign || this.chatPermissions?.is_super_admin || false;
                const canTransferOwnership = this.chatPermissions?.can_transfer_ownership || this.chatPermissions?.is_super_admin || false;

                // Debug: Log conversations with labels
                const conversationsWithLabels = conversationsToRender.filter(c => c.labels && c.labels.length > 0);

                // Preserve search indicator if it exists
                const existingIndicator = container.querySelector('.search-status-indicator');
                const indicatorHTML = existingIndicator ? existingIndicator.outerHTML : '';

                container.innerHTML = conversationsToRender.map(c => {
                    // UPDATED: Multiple Agent Assignment
                    const isOwner = c.owner_id === this.currentUserId;
                    const isAssistant = c.assistants && c.assistants.some(a => a.id === this.currentUserId);
                    const isUnassigned = !c.owner_id && (!c.assistants || c.assistants.length === 0);
                    const isAssignedToMe = isOwner || isAssistant;

                    let assignmentClass = 'unassigned';
                    if (isOwner) {
                        assignmentClass = 'assigned-to-me owner';
                    } else if (isAssistant) {
                        assignmentClass = 'assigned-to-me assistant';
                    } else if (!isUnassigned) {
                        assignmentClass = 'assigned-to-other';
                    }

                    // Build menu items based on role and archived status
                    let menuItems = '';

                    // For archived conversations, show ONLY unarchive option
                    if (c.status === 'archived') {
                        menuItems += `
                                    <button class="conversation-menu-item" onclick="event.stopPropagation(); unarchiveConversation(${c.id})">
                                        <i class="mdi mdi-archive-arrow-up"></i>
                                        <span>Unarchive</span>
                                    </button>
                                `;
                    } else {
                        // For non-archived conversations, show all options

                        // Assign agent menu item (for users with assignment permission)
                        // if (canAssign) {
                        //     menuItems += `
                        //             <button class="conversation-menu-item" onclick="event.stopPropagation(); openAssignAgentModal(${c.id})">
                        //                 <i class="mdi mdi-account-plus"></i>
                        //                 <span>Assign agent</span>
                        //             </button>
                        //         `;
                        // }

                        // Manage Assignment menu item (for owner OR users with assignment permission)
                        const canManageAssignment = isOwner || canAssign;
                        if (canManageAssignment) {
                            menuItems += `
                                        <button class="conversation-menu-item" onclick="event.stopPropagation(); openAssignmentManagementModal(${c.id})">
                                            <i class="mdi mdi-account-multiple"></i>
                                            <span>Manage Assignment</span>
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

                        // Favorite/Unfavorite menu item (for all users)
                        const favoriteIcon = c.is_favorite ? 'mdi-star-off' : 'mdi-star-outline';
                        const favoriteText = c.is_favorite ? 'Remove from Favorites' : 'Add to Favorites';
                        menuItems += `
                                <button class="conversation-menu-item" onclick="event.stopPropagation(); toggleFavoriteConversation(${c.id}, ${c.is_favorite})">
                                    <i class="mdi ${favoriteIcon}"></i>
                                    <span>${favoriteText}</span>
                                </button>
                            `;



                        // Pin/Unpin menu item (for all users)
                        const pinIcon = c.is_pinned ? 'mdi-pin-off' : 'mdi-pin';
                        const pinText = c.is_pinned ? 'Unpin' : 'Pin';
                        menuItems += `
                                    <button class="conversation-menu-item" onclick="event.stopPropagation(); togglePinConversation(${c.id}, ${c.is_pinned})">
                                        <i class="mdi ${pinIcon}"></i>
                                        <span>${pinText}</span>
                                    </button>
                                `;

                        // Archive menu item (for all users)
                        menuItems += `
                                    <button class="conversation-menu-item" onclick="event.stopPropagation(); archiveConversation(${c.id})">
                                        <i class="mdi mdi-archive"></i>
                                        <span>Archive</span>
                                    </button>
                                `;

                        // Share Link menu item (for all users)
                        menuItems += `
                                    <button class="conversation-menu-item" onclick="event.stopPropagation(); shareConversationLink(${c.id})">
                                        <i class="mdi mdi-share-variant"></i>
                                        <span>Share Link</span>
                                    </button>
                                `;
                    }

                    // if channel is 0 then channel name get current screen channel name
                    let currnetChannelID = this.currentChannel == 0;
                    let channelName = '';
                    if (currnetChannelID) {
                        channelName = c.channel.name;
                    }
                    // Check if this conversation has a draft (only show if NOT active)
                    const convId = String(c.id);
                    const draft = this.drafts[convId];
                    const showDraft = draft && this.activeConversation != c.id;

                    // Use parseFormattedText to handle WhatsApp-style formatting in preview
                    const plainPreview = c.preview ? parseFormattedText(c.preview, c.has_formatting || false) : 'No messages yet';

                    // Limit draft preview to 20 characters
                    let preview;
                    if (showDraft) {
                        const draftText = parseFormattedText(draft, true);
                        const truncatedDraft = draftText.length > 20 ? draftText.substring(0, 20) + '...' :
                            draftText;
                        preview =
                            `<span style="color: #28a745; font-weight: 500;">Draft: </span>${truncatedDraft}`;
                    } else {
                        preview = plainPreview;
                    }

                    const isSelected = window.selectionManager && window.selectionManager.isSelected(c.id);
                    const displayName = this.getConversationDisplayName(c);
                    const shouldShowPhoneLine = !c.is_group_chat && c.contact?.phone &&
                        (this.isLikelyNumericName(displayName) || displayName === 'Unknown Contact');

                    const isActive = this.activeConversation == c.id;
                    return `
                            <div class="conversation-item ${assignmentClass} ${isSelected ? 'selected' : ''} ${isActive ? 'active' : ''}" data-conversation-id="${c.id}">
                                <input type="checkbox"
                                       class="conversation-checkbox"
                                       data-conversation-id="${c.id}"
                                       ${isSelected ? 'checked' : ''}
                                       onclick="event.stopPropagation(); handleConversationSelect(${c.id}, this.checked)">
                                <div class="conversation-avatar">
                                    ${c.contact.avatar ? `<img src="${c.contact.avatar}" alt="Avatar">` : this.getInitials(displayName)}
                                ${c.is_group_chat ? '<span class="group-chat-badge" title="Periskope Group Chat"><i class="mdi mdi-account-group"></i></span>' : ''}
                                </div>
                                <div class="conversation-details">
                                    <small class="conversation-channel text-muted">${channelName}</small>
                                    <h6 class="conversation-name">${this.escapeHtml(displayName)}${c.is_group_chat ? ' <span class="group-chat-label"><i class="mdi mdi-account-group"></i>Group</span>' : ''}</h6>
                                     ${shouldShowPhoneLine ? `<small class="conversation-phone text-muted"><i class="mdi mdi-whatsapp"></i> ${formatWhatsAppNumber(c.contact.phone)}</small>` : ''}
                                    <p class="conversation-preview">${preview}</p>
                                    ${this.renderAssignmentInfo(c, isOwner, isAssistant, isUnassigned)}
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
                                    <span class="conversation-time">${c.last_activity_human_differ}</span>
                                    <div class="conversation-status">
                                        ${c.unread_count > 0 ? `<span class="unread-count">${c.unread_count}</span>` : ''}
                                        ${c.is_favorite ? '<i class="mdi mdi-star favorite-indicator" title="Favorite conversation"></i>' : ''}
                                    ${c.is_pinned ? '<i class="mdi mdi-pin pin-indicator" title="Pinned conversation"></i>' : ''}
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

                // Restore search indicator if it existed and search is still active
                if (indicatorHTML && isSearchActive) {
                    container.insertAdjacentHTML('afterbegin', indicatorHTML);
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
                this.isUserAtBottom = true; // Reset scroll state for new conversation
                const previousConversationId = this.activeConversation;

                try {
                    // Deactivate any live formatting before switching
                    if (liveFormattingMode) {
                        deactivateLiveFormatting();
                    }

                    // Save current draft and clear timers (DRY helper)
                    this.saveCurrentDraftAndClearPendingTimers();
                    this.closeConversationSearch();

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

                    // Update previous conversation's preview to show draft (only if item exists in DOM)
                    if (previousConversationId && previousConversationId != conversationId) {
                        const prevItem = document.querySelector(`[data-conversation-id="${previousConversationId}"]`);
                        if (prevItem) {
                            this.updateDraftIndicator(previousConversationId);
                        }
                    }

                    // Update new conversation's preview to hide draft (only if item exists in DOM)
                    const currentItem = document.querySelector(`[data-conversation-id="${conversationId}"]`);
                    if (currentItem) {
                        this.updateDraftIndicator(conversationId);
                    }

                    // Unsubscribe from previous channels
                    this.leaveRealtimeChannels();

                    // Subscribe to this conversation's channels
                    this.joinRealtimeChannels(conversationId);

                    // Load messages and check assignment status
                    const loadResult = await this.loadMessages(conversationId);
                    if (loadResult === false) {
                        return;
                    }
                    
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
                } catch (error) {
                    console.error(`Error switching to conversation ${conversationId}:`, error);
                } finally {
                    this.isSwitchingConversation = false;
                }
            }

            clearMessagesAndShowLoading() {
                const messagesContainer = document.getElementById('messagesContainer');
                if (messagesContainer) {
                    messagesContainer.innerHTML =
                        '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading messages...</div>';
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

                const assignBtn = document.getElementById('assignToMeBtn');
                const assignBtnMobile = document.getElementById('assignToMeBtnMobile');
                const messageInputArea = document.getElementById('messageInputArea');
                if (assignBtn) assignBtn.style.display = 'none';
                if (assignBtnMobile) assignBtnMobile.style.display = 'none';
                if (messageInputArea) messageInputArea.style.display = 'none';

                // ✅ FIX: Clear 24-hour window notification when switching conversations
                const notification = document.getElementById('whatsappWindowNotification');
                if (notification) {
                    notification.style.display = 'none';
                }
            }

            async loadMessages(conversationId, beforeId = null) {
                const messagesContainer = document.getElementById('messagesContainer');
                const chatHeader = document.getElementById('chatHeader');
                const isLoadMore = !!beforeId;

                if (isLoadMore && this.isLoadingMore) return;
                if (isLoadMore) {
                    this.isLoadingMore = true;
                    this.showLoadMoreLoading(true);
                }

                try {
                    const url = beforeId ?
                        `/conversations/api/conversation/${conversationId}/messages?before_id=${beforeId}` :
                        `/conversations/api/conversation/${conversationId}/messages`;

                    const res = await fetch(url);

                    if (res.status === 403) {
                        if (!isLoadMore) {
                            chatHeader.style.display = 'none';
                            messagesContainer.innerHTML =
                                '<div class="empty-state">' +
                                '<i class="mdi mdi-lock"></i>' +
                                '<h6>Unauthorized</h6>' +
                                '<p>You do not have permission to view this conversation.</p>' +
                                '<button class="btn btn-primary mt-3 d-block d-sm-none" onclick="$(\'.back-icon\').click()">Go Back</button>' +
                                '</div>';
                            
                            // Hide input area so user cannot send messages
                            const messageInputArea = document.getElementById('messageInputArea');
                            if (messageInputArea) messageInputArea.style.display = 'none';
                        }
                        return false;
                    }

                    const data = await res.json();

                    if (data.success) {
                        if (!isLoadMore) {
                            // Initial load
                            this.isGroupChat = data.conversation.is_group_chat || false;
                            this.orgPhone = data.conversation.org_phone || null;
                            this.orgIsMember = data.conversation.org_is_member !== false; // default true
                            this.updateChatHeader(data.conversation);
                            this.updateGroupLeftIndicator();
                            this.updateTelegramDeletedIndicator(data.conversation);

                            // Fetch group participants map for @mention resolution
                            if (this.isGroupChat) {
                                await this.fetchGroupParticipantsMap(conversationId);
                            } else {
                                this.groupParticipantsMap = {};
                                this.groupParticipantsList = [];
                            }

                            this.currentMessages = data.messages;
                            this.hasMoreMessages = data.has_more;
                            this.renderMessages(this.currentMessages, true); // Initial load, should scroll
                            this.markConversationAsRead(conversationId);

                            if (data.conversation.channel.type == 'whatsapp') {
                                setTimeout(() => {
                                    if (this.activeConversation == conversationId) {
                                        this.syncMessageStatuses(conversationId);
                                    }
                                }, 1000);
                            }
                        } else {
                            // Loading older messages
                            if (this.activeConversation != conversationId) return;

                            const olderMessages = data.messages;
                            this.hasMoreMessages = data.has_more;

                            if (olderMessages.length > 0) {
                                // Prepend older messages to the array
                                this.currentMessages = [...olderMessages, ...this.currentMessages];

                                // Maintain scroll position
                                const oldScrollHeight = messagesContainer.scrollHeight;

                                // Re-render without force scrolling
                                this.renderMessages(this.currentMessages, false);

                                // Set scroll to old position manually (already doing this above, but double check)
                                const newScrollHeight = messagesContainer.scrollHeight;
                                messagesContainer.scrollTop = newScrollHeight - oldScrollHeight;
                            }
                        }
                    } else {
                        if (!isLoadMore) {
                            messagesContainer.innerHTML =
                                '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
                        }
                    }
                } catch (e) {
                    console.error('Error loading messages:', e);
                    if (!isLoadMore) {
                        messagesContainer.innerHTML =
                            '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
                    }
                } finally {
                    if (isLoadMore) {
                        this.isLoadingMore = false;
                        this.showLoadMoreLoading(false);
                    }
                }
            }

            async loadMoreMessages() {
                if (!this.activeConversation || !this.hasMoreMessages || this.isLoadingMore) return;

                // Find the ID of the oldest message we currently have
                if (this.currentMessages.length > 0) {
                    const oldestId = this.currentMessages[0].id;
                    await this.loadMessages(this.activeConversation, oldestId);
                }
            }

            showLoadMoreLoading(show) {
                const btn = document.getElementById('loadMoreBtn');
                if (!btn) return;
                if (show) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Loading...';
                } else {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="mdi mdi-arrow-up"></i> Load older messages';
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
                            // Update statuses in currentMessages
                            const newMessagesMap = new Map(messagesData.messages.map(m => [m.id, m]));

                            this.currentMessages = this.currentMessages.map(m => {
                                if (newMessagesMap.has(m.id)) {
                                    return { ...m, ...newMessagesMap.get(m.id) };
                                }
                                return m;
                            });

                            this.renderMessages(this.currentMessages, false); // Don't scroll on background sync
                        }
                    }
                } catch (e) {
                    // Don't show error to user, this is a background operation
                }
            }

            renderMessages(messages, shouldScroll = true) {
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

                const dedupeKey = (m) => {
                    if (m.id) {
                        return `id:${m.id}`;
                    }
                    const createdAt = m.created_at || '';
                    const content = (m.content || '').trim();
                    const type = m.message_type || '';
                    const sender = (m.sender?.name || m.sender?.email || '').toLowerCase();
                    return `fallback:${type}:${createdAt}:${content}:${sender}`;
                };

                const seen = new Set();
                const uniqueMessages = [];
                for (const m of messages) {
                    const key = dedupeKey(m);
                    if (seen.has(key)) {
                        continue;
                    }
                    seen.add(key);
                    uniqueMessages.push(m);
                }

                // Use array for better performance than string concatenation
                const htmlParts = [];

                // Add "Load More" button if there are more messages
                if (this.hasMoreMessages) {
                    htmlParts.push(`
                                    <div class="load-more-container text-center my-3" id="loadMoreContainer">
                                        <button id="loadMoreBtn" class="btn btn-sm btn-outline-primary" onclick="window.conversationChat.loadMoreMessages()">
                                            <i class="mdi mdi-arrow-up"></i> Load older messages
                                        </button>
                                    </div>
                                `);
                }

                let lastDate = null;

                // Pre-calculate today and yesterday once
                const today = new Date(new Date().toLocaleString('en-US', {
                    timeZone: 'Asia/Kolkata'
                }));
                const todayString = today.toDateString();
                const yesterday = new Date(today);
                yesterday.setDate(yesterday.getDate() - 1);
                const yesterdayString = yesterday.toDateString();

                uniqueMessages.forEach(m => {
                    // Get date in IST
                    const messageDate = new Date(m.created_at);
                    const istDate = new Date(messageDate.toLocaleString('en-US', {
                        timeZone: 'Asia/Kolkata'
                    }));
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

                    // Check if message is deleted
                    if (m.deleted_at) {
                        const isCurrentUser = m.deleted_by === this.currentUserId;
                        const deletedByName = isCurrentUser ? 'You' : (m.deleted_by_name || 'Someone');
                        const deletedAvatarName = this.isGroupChat && m.message_type === 'incoming'
                            ? (m.group_sender_name || m.sender?.name || 'Unknown')
                            : (m.sender?.name || 'Unknown');

                        htmlParts.push(`
                                        <div class="message-item ${m.message_type} deleted-message" data-message-id="${m.id}">
                                            <div class="message-avatar">${this.getInitials(deletedAvatarName)}</div>
                                            <div class="message-content">
                                                <div class="deleted-message-placeholder">
                                                    <i class="mdi mdi-delete-outline"></i>
                                                    <span>${isCurrentUser ? 'You deleted this message' : `Message deleted by ${deletedByName}`}<span class="deleted-timestamp"> • ${this.formatTime(m.deleted_at)}</span></span>
                                                </div>
                                            </div>
                                        </div>
                                    `);
                        return; // Skip normal rendering for deleted messages
                    }

                    // Add message
                    const messageStatus = m.status || (m.message_type === 'outgoing' ? 'sent' : null);

                    // Parse formatted text (HTML from Quill or backend)
                    // Use formatted_content (HTML) if available, otherwise use content (markdown)
                    const contentToDisplay = m.formatted_content || m.content;
                    let messageContent = parseFormattedText(contentToDisplay, m.has_formatting || false);
                    messageContent = this.renderSpecialMessageContent(m, messageContent);

                    // Resolve @mentions: replace @<phone> with saved contact name
                    if (this.isGroupChat) {
                        messageContent = this.resolveMentions(messageContent);
                    }

                    // Highlight search terms in message content if there's an active search
                    if (this.searchManager && this.searchManager.isSearchActive()) {
                        messageContent = this.highlightSearchTerms(messageContent, this.searchManager
                            .getCurrentQuery());
                    }

                    // Render attachments if present
                    // ✅ FIX: Check BOTH keys for compatibility (attachments OR uploaded_attachments)
                    let attachmentsHtml = '';
                    const messageAttachments = m.attachments || m.uploaded_attachments || [];
                    if (messageAttachments && messageAttachments.length > 0) {
                        attachmentsHtml = this.renderAttachments(messageAttachments);
                    }

                    // For group chats, build sender label above message bubble
                    let groupSenderLabel = '';
                    if (this.isGroupChat && m.message_type === 'incoming') {
                        const senderDisplayName = formatWhatsAppNumber(m.group_sender_name || m.sender?.name) || 'Unknown';
                        const senderPhone = m.group_sender_phone || '';
                        const senderColor = this.getGroupSenderColor(senderDisplayName);
                        groupSenderLabel = `<div class="group-sender-name" style="color: ${senderColor};">
                                <span class="sender-name-text">${this.escapeHtml(senderDisplayName)}</span>
                            </div>`;
                    }

                    // For group chats, show CRM user name on outgoing messages (multi-user attribution)
                    let crmSenderLabel = '';
                    if (this.isGroupChat && m.message_type === 'outgoing' && m.actual_sender_user_name) {
                        const crmColor = this.getGroupSenderColor(m.actual_sender_user_name);
                        crmSenderLabel = `<div class="group-sender-name crm-sender" style="color: ${crmColor};">
                            <span class="sender-name-text">${this.escapeHtml(m.actual_sender_user_name)}</span>
                            <span class="crm-badge">CRM</span>
                        </div>`;
                    }

                    // For group chats, use sender name for avatar; for outgoing, use channel/org
                    const avatarName = m.message_type === 'incoming'
                        ? (this.isGroupChat ? (m.group_sender_name || m.sender?.name) : m.sender?.name) || 'Unknown'
                        : (m.actual_sender_user_name || m.sender?.name || 'Unknown');

                    // Render quoted message if present
                    let quotedMessageHtml = '';
                    if (m.parent_message_id || m.quoted_message_payload) {
                        quotedMessageHtml = this.renderQuotedMessage(m);
                    }

                    // Add reply button
                    const replyButtonHtml = `<button class="message-reply-btn" title="Reply" onclick="window.conversationChat.replyToMessage('${m.id}')">
                        <i class="mdi mdi-reply"></i>
                    </button>`;

                    htmlParts.push(`
                                <div class="message-item ${m.message_type}" data-message-id="${m.id}">
                                    <div class="message-avatar">${this.getInitials(avatarName)}</div>
                                    <div class="message-content">
                                        ${groupSenderLabel}
                                    ${crmSenderLabel}
                                        <div class="message-bubble">
                                            ${quotedMessageHtml}
                                        ${attachmentsHtml}
                                            ${messageContent ? `<div class="message-text">${messageContent}</div>` : ''}
                                            <div class="message-time">
                                                ${this.formatTime(m.created_at)}
                                                ${m.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus, m.error_details) : ''}
                                            </div>
                                        </div>
                                    ${replyButtonHtml}
                                    </div>
                                </div>
                            `);
                });

                // Single DOM update is much faster
                container.innerHTML = htmlParts.join('');

                // Store initial scroll height to detect changes
                const initialHeight = container.scrollHeight;

                // Setup Search Navigation or Smooth scroll to bottom
                const doScroll = () => {
                    if (this.searchManager && this.searchManager.isSearchActive()) {
                        // Gather all highlights
                        this.searchMatches = Array.from(container.querySelectorAll('mark.search-highlight'));

                        // Show/hide navigation bar and setup first match
                        const matchNav = document.getElementById('searchMatchNav');
                        if (matchNav) {
                            if (this.searchMatches.length > 0) {
                                matchNav.style.display = 'flex';
                                this.currentSearchMatchIndex = 0;
                                this.highlightActiveSearchMatch();
                            } else {
                                matchNav.style.display = 'none';
                                container.scrollTop = container.scrollHeight;
                            }
                        } else {
                            // Fallback if nav element not found
                            const firstHighlight = container.querySelector('mark');
                            if (firstHighlight) {
                                firstHighlight.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            } else {
                                container.scrollTop = container.scrollHeight;
                            }
                        }
                    } else {
                        const matchNav = document.getElementById('searchMatchNav');
                        if (matchNav) matchNav.style.display = 'none';
                        this.searchMatches = [];
                        this.currentSearchMatchIndex = -1;

                        // Smart Scroll: Only scroll if user is already at bottom or forced
                        if (shouldScroll || this.isUserAtBottom) {
                            container.scrollTop = container.scrollHeight;
                        }
                    }
                };

                // Initial scroll only if requested
                if (shouldScroll) {
                    requestAnimationFrame(doScroll);
                }

                // ✅ FIX: Scroll to bottom after images and videos load
                this.scrollToBottomAfterMediaLoads(container, shouldScroll);
            }

            // ==========================================
            // LOGIC FOR SEARCH NAV MATCHES
            // ==========================================
            highlightActiveSearchMatch() {
                if (!this.searchMatches || this.searchMatches.length === 0) return;

                // Remove active class from all matches
                this.searchMatches.forEach(match => match.classList.remove('active-match'));

                // Add active class to current
                const currentMatch = this.searchMatches[this.currentSearchMatchIndex];
                if (currentMatch) {
                    currentMatch.classList.add('active-match');

                    // Update text
                    const matchText = document.getElementById('searchMatchText');
                    if (matchText) {
                        matchText.innerText = `${this.currentSearchMatchIndex + 1} of ${this.searchMatches.length}`;
                    }

                    // Scroll into view
                    currentMatch.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }

            nextSearchMatch() {
                if (!this.searchMatches || this.searchMatches.length === 0) return;
                this.currentSearchMatchIndex = (this.currentSearchMatchIndex + 1) % this.searchMatches.length;
                this.highlightActiveSearchMatch();
            }

            prevSearchMatch() {
                if (!this.searchMatches || this.searchMatches.length === 0) return;
                this.currentSearchMatchIndex = (this.currentSearchMatchIndex - 1 + this.searchMatches.length) % this.searchMatches.length;
                this.highlightActiveSearchMatch();
            }

            closeSearchMatchNav() {
                const matchNav = document.getElementById('searchMatchNav');
                if (matchNav) matchNav.style.display = 'none';
                if (this.searchManager) {
                    this.searchManager.clearSearch();
                }
            }

            // ==========================================
            // SINGLE CONVERSATION SEARCH LOGIC
            // ==========================================
            toggleConversationSearch() {
                const input = document.getElementById('conversationSearchInput');
                const inputContainer = document.getElementById('conversationSearchInputContainer');
                const toggleBtn = document.getElementById('toggleConversationSearchBtn');
                if (!input || !inputContainer || !toggleBtn) return;

                if (inputContainer.style.display === 'none' || inputContainer.style.display === '') {
                    inputContainer.style.display = 'flex';
                    toggleBtn.title = 'Close search';
                    toggleBtn.innerHTML = '<i class="mdi mdi-close"></i>';
                    input.focus();
                } else {
                    this.closeConversationSearch();
                }
            }

            async executeConversationSearch() {
                const input = document.getElementById('conversationSearchInput');
                if (!input) return;

                const query = input.value.trim();
                // Close results if empty
                if (!query) {
                    this.closeConversationSearch();
                    return;
                }

                if (!this.activeConversation) return;

                const resultsContainer = document.getElementById('conversationSearchResults');
                const messagesContainer = document.getElementById('messagesContainer');
                const list = document.getElementById('conversationSearchResultsList');
                const queryDisplay = document.getElementById('conversationSearchQueryDisplay');

                if (!resultsContainer || !messagesContainer || !list || !queryDisplay) return;

                // Show loading state
                messagesContainer.classList.add('d-none');
                resultsContainer.classList.remove('d-none');
                queryDisplay.innerHTML = `Searching for "<strong>${this.escapeHtml(query)}</strong>"...`;
                list.innerHTML = '<div class="text-center p-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';

                try {
                    const response = await fetch(`/conversations/api/conversation/${this.activeConversation}/search?query=${encodeURIComponent(query)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    const data = await response.json();

                    if (data.success) {
                        queryDisplay.innerHTML = `Found ${data.messages.length} results for "<strong>${this.escapeHtml(query)}</strong>"`;
                        this.renderConversationSearchResults(data.messages, query);
                    } else {
                        throw new Error(data.error || 'Search failed');
                    }
                } catch (error) {
                    console.error('Search error:', error);
                    list.innerHTML = `<div class="alert alert-danger m-3">Error fetching results: ${error.message}</div>`;
                }
            }

            renderConversationSearchResults(messages, query) {
                const list = document.getElementById('conversationSearchResultsList');
                if (!messages || messages.length === 0) {
                    list.innerHTML = `<div class="text-center text-muted p-4">
                        <i class="mdi mdi-text-box-search-outline" style="font-size: 48px; opacity: 0.5;"></i>
                        <p class="mt-2">No messages found matching "<strong>${this.escapeHtml(query)}</strong>"</p>
                    </div>`;
                    return;
                }

                let html = '';
                // The results come back ascending (oldest first). We keep that order.
                messages.forEach(msg => {
                    const date = msg.created_at ? new Date(msg.created_at).toLocaleString() : '';
                    const sender = msg.sender_name || 'Unknown';
                    const isOutgoing = msg.message_type === 1;

                    // Highlight the query term manually since we're writing raw HTML
                    let safeContent = this.escapeHtml(msg.content || '');

                    if (query) {
                        try {
                            const escapeRegExp = (string) => string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                            const regex = new RegExp(`(${escapeRegExp(query)})`, 'gi');
                            safeContent = safeContent.replace(regex, '<mark class="search-highlight">$1</mark>');
                        } catch(e) { /* fallback if regex fails */ }
                    }

                    html += `
                        <div class="message-item ${isOutgoing ? 'outgoing' : 'incoming'}" style="margin-bottom: 15px;">
                            <div class="message-content" style="background: ${isOutgoing ? '#e3f2fd' : '#fff'}; border: 1px solid ${isOutgoing ? '#bbdefb' : '#e9ecef'}; border-radius: 8px; padding: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); width: 100%;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 0.8em; color: #6c757d;">
                                    <strong><i class="mdi ${isOutgoing ? 'mdi-account-tie' : 'mdi-account'}"></i> ${this.escapeHtml(sender)}</strong>
                                    <span>${date}</span>
                                </div>
                                <div style="font-size: 0.95em;">${safeContent}</div>
                            </div>
                        </div>
                    `;
                });
                list.innerHTML = html;
            }

            closeConversationSearch() {
                const input = document.getElementById('conversationSearchInput');
                const inputContainer = document.getElementById('conversationSearchInputContainer');
                const toggleBtn = document.getElementById('toggleConversationSearchBtn');
                if (input) {
                    input.value = '';
                }
                if (inputContainer) {
                    inputContainer.style.display = 'none';
                }
                if (toggleBtn) {
                    toggleBtn.title = 'Search this conversation';
                    toggleBtn.innerHTML = '<i class="mdi mdi-magnify"></i>';
                }

                const resultsContainer = document.getElementById('conversationSearchResults');
                if (resultsContainer) {
                    resultsContainer.classList.add('d-none');
                }

                const messagesContainer = document.getElementById('messagesContainer');
                if (this.activeConversation && messagesContainer) {
                    messagesContainer.classList.remove('d-none');
                    this.scrollToBottomAfterMediaLoads(messagesContainer);
                }
            }

            /**
             * Scroll to bottom after all media (images/videos) have loaded
             * This ensures the scroll position is correct even after lazy-loaded content
             */
            scrollToBottomAfterMediaLoads(container, shouldScroll = true) {
                if (!shouldScroll) return; // Exit early if we don't want to scroll

                // Scroll function that respects user intent
                const scrollToBottom = () => {
                    if (this.isUserAtBottom) {
                        container.scrollTop = container.scrollHeight;
                    }
                };

                // Get all images and videos
                const images = container.querySelectorAll('img.attachment-thumbnail');
                const videos = container.querySelectorAll('video.attachment-video-player');

                // Handle each image load
                images.forEach(img => {
                    const handleImageLoad = () => {
                        requestAnimationFrame(scrollToBottom);
                    };

                    if (img.complete && img.naturalHeight !== 0) {
                        // Image already loaded
                        handleImageLoad();
                    } else {
                        // Wait for image to load
                        img.addEventListener('load', handleImageLoad, {
                            once: true
                        });
                        img.addEventListener('error', handleImageLoad, {
                            once: true
                        });
                    }
                });

                // Handle each video metadata load
                videos.forEach(video => {
                    const handleVideoLoad = () => {
                        requestAnimationFrame(scrollToBottom);
                    };
                    video.addEventListener('loadedmetadata', handleVideoLoad, {
                        once: true
                    });
                });

                // Progressive fallback scrolls to handle any edge cases
                const fallbackScrolls = [100, 300, 600, 1000, 1500];
                fallbackScrolls.forEach(delay => {
                    // setTimeout(() => {
                    //     if (!userHasScrolledUp) {
                    //         scrollToBottom();
                    //     }
                    // }, delay);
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
                const assignBtn = document.getElementById('assignToMeBtn');
                const assignBtnMobile = document.getElementById('assignToMeBtnMobile');
                const messageInputArea = document.getElementById('messageInputArea');
                if (assignBtn) assignBtn.style.display = 'none';
                if (assignBtnMobile) assignBtnMobile.style.display = 'none';
                if (messageInputArea) messageInputArea.style.display = 'none';

                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/assignment-status`);
                    const data = await response.json();
                    if (data.success) {
                        this.updateAssignmentUI(data);
                    }
                } catch (error) {
                    console.error('Error checking assignment status:', error);
                }
            }

            updateAssignmentUI(assignmentData) {
                const assignBtn = document.getElementById('assignToMeBtn');
                const assignBtnMobile = document.getElementById('assignToMeBtnMobile');
                const messageInputArea = document.getElementById('messageInputArea');
                const sendButton = document.getElementById('sendButton');
                const readOnlyIndicator = document.getElementById('readOnlyIndicator');
                const groupLeftIndicator = document.getElementById('groupLeftIndicator');
                const telegramDeletedIndicator = document.getElementById('telegramDeletedIndicator');

                // Check if conversation is archived
                const conversation = this.conversations.find(c => c.id == this.activeConversation);
                const isArchived = conversation && conversation.status === 'archived';

                // Check if org number has left/been removed from the group
                const isGroupLeft = this.isGroupChat && !this.orgIsMember;

                // Check if user has "discuss" permission (required to chat/send messages)
                // IMPORTANT: Role permission is FIRST PRIORITY - even owners need discuss permission
                const hasDiscussPermission = this.chatPermissions?.can_discuss ||
                    this.chatPermissions?.can_assign ||
                    this.chatPermissions?.can_transfer_ownership ||
                    this.chatPermissions?.is_super_admin || false;

                // Use the loaded conversation state as the primary source of truth for assignment.
                const isOwner = conversation?.owner_id === this.currentUserId;
                const isAssistant = !!(conversation?.assistants && conversation.assistants.some(a => a.id === this.currentUserId));
                const isActuallyUnassigned = !!conversation && !conversation.owner_id &&
                    (!conversation.assistants || conversation.assistants.length === 0);
                const isAssignedToMe = isOwner || isAssistant || assignmentData.is_assigned_to_current_user;

                // Helper to hide all action elements
                const hideAll = () => {
                    assignBtn.style.display = 'none';
                    if (assignBtnMobile) assignBtnMobile.style.display = 'none';
                    messageInputArea.style.display = 'none';
                    if (readOnlyIndicator) readOnlyIndicator.style.display = 'none';
                    if (groupLeftIndicator) groupLeftIndicator.style.display = 'none';

                    if (sendButton) sendButton.disabled = true;
                };

                const isSuperAdmin = this.chatPermissions?.is_super_admin || false;

                if (isGroupLeft) {
                    // Org phone is no longer a member of the group — cannot send messages
                    hideAll();
                    if (groupLeftIndicator) groupLeftIndicator.style.display = 'block';
                } else if (isArchived) {
                    // Conversation is archived - disable message input
                    hideAll();
                } else if (!hasDiscussPermission) {
                    // User doesn't have discuss permission - show read-only indicator
                    // This applies even if user is the owner/assistant!
                    hideAll();
                    if (readOnlyIndicator) readOnlyIndicator.style.display = 'block';
                } else if (isActuallyUnassigned && assignmentData.requires_assignment && hasDiscussPermission && !isAssignedToMe && !isSuperAdmin) {
                    // Conversation is unassigned AND user has permission to self-assign - show button
                    hideAll();
                    assignBtn.style.display = 'inline-block';
                    assignBtn.innerHTML = `<i class="mdi mdi-account-plus"></i> Assign to Me`;
                    if (assignBtnMobile) assignBtnMobile.style.display = 'inline-block';
                } else if (assignmentData.can_send_messages) {
                    // User has permission AND can send messages - show input
                    hideAll();
                    messageInputArea.style.display = 'block';
                    if (sendButton) sendButton.disabled = false;
                } else {
                    // Conversation is assigned to someone else OR user can't access
                    hideAll();
                }
            }

            /**
             * Show or hide the group-left indicator based on org membership status.
             * Called after loadMessages sets this.orgIsMember.
             */
            updateGroupLeftIndicator() {
                const groupLeftIndicator = document.getElementById('groupLeftIndicator');
                if (!groupLeftIndicator) return;

                if (this.isGroupChat && !this.orgIsMember) {
                    groupLeftIndicator.style.display = 'block';
                    // Also hide message input if it's showing
                    const messageInputArea = document.getElementById('messageInputArea');
                    if (messageInputArea) messageInputArea.style.display = 'none';
                } else {
                    groupLeftIndicator.style.display = 'none';
                }
            }

            updateTelegramDeletedIndicator(conversation) {
                const telegramDeletedIndicator = document.getElementById('telegramDeletedIndicator');
                const telegramDeletedNoticeText = document.getElementById('telegramDeletedNoticeText');

                if (!telegramDeletedIndicator) return;

                const channelType = (conversation?.channel?.type || '').toLowerCase();
                const isTelegramGroup = !!conversation?.is_group_chat && channelType.includes('telegram');

                // Fallback for older archived Telegram groups that were archived before the metadata flag existed.
                const isLikelyLegacyDeletedTelegramGroup = isTelegramGroup && conversation?.status === 'archived';
                const isTelegramDeleted = !!conversation?.telegram_deleted_from_app || isLikelyLegacyDeletedTelegramGroup;
                const noticeText = conversation?.telegram_deleted_notice || 'This group was deleted from the Telegram app.';

                if (isTelegramDeleted) {
                    if (telegramDeletedNoticeText) {
                        telegramDeletedNoticeText.innerHTML = '<strong>Telegram notice:</strong> ' + this.escapeHtml(noticeText);
                    }
                    telegramDeletedIndicator.style.display = 'block';
                } else {
                    telegramDeletedIndicator.style.display = 'none';
                }
            }

            /**
             * Fetch group participants and build a phone → name map for @mention resolution.
             * Called when loading a group chat conversation.
             */
            async fetchGroupParticipantsMap(conversationId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/group-participants?include_inactive=1`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }
                    });
                    const data = await response.json();

                    if (data.success && data.participants) {
                        const map = {};
                        data.participants.forEach(p => {
                            if (p.phone) {
                                // Store with normalized phone (digits only) for reliable matching
                                const normalizedPhone = p.phone.replace(/\D/g, '');
                                if (p.name && p.name !== normalizedPhone) {
                                    map[normalizedPhone] = p.name;
                                }
                            }
                        });
                        this.groupParticipantsMap = map;

                        // Also store the full participants list for the @mention dropdown
                        this.groupParticipantsList = data.participants
                            .filter(p => p.phone && p.is_active && p.status === 'active')
                            .map(p => ({
                                phone: p.phone.replace(/@.*$/, ''),
                                name: p.name || p.phone.replace(/@.*$/, ''),
                                is_admin: p.is_admin || false,
                                is_internal: false
                            }));

                        // If mention dropdown is active, re-filter and re-render it with new data
                        if (this.mentionState && this.mentionState.active) {
                            this._checkMentionTriggerImpl();
                        }
                    }
                } catch (error) {
                    console.error('Error fetching group participants map:', error);
                    this.groupParticipantsMap = {};
                    this.groupParticipantsList = [];
                }
            }

            /**
             * Resolve @mentions in message content.
             * Replaces @<phone_number> with the saved contact name from the groupParticipantsMap.
             * If no name is found, the original @<number> is kept.
             */
            resolveMentions(html) {
                if (!html || Object.keys(this.groupParticipantsMap).length === 0) return html;

                // Match @<digits> patterns (phone numbers are typically 10-15 digits)
                return html.replace(/@(\d{7,15})/g, (match, phone) => {
                    const normalizedPhone = phone.replace(/\D/g, '');
                    const name = this.groupParticipantsMap[normalizedPhone];
                    if (name) {
                        return `<span class="mention-tag" title="${phone}">@${this.escapeHtml(name)}</span>`;
                    }
                    return `@${formatWhatsAppNumber(phone)}`; // Format unknown mentions
                });
            }

            // ============================================
            // @MENTION DROPDOWN (WhatsApp-style participant picker)
            // ============================================

            /**
             * Initialize the mention dropdown system.
             * Hooks into Quill's text-change event to detect @ triggers.
             */
            initMentionDropdown() {
                this.mentionState = {
                    active: false,       // Whether the dropdown is currently shown
                    triggerIndex: -1,     // Character index of the @ in Quill
                    query: '',           // Text typed after @
                    selectedIndex: 0,    // Currently highlighted item
                    filteredList: [],    // Filtered participants for current query
                };

                // Map of display-name → phone for mentions inserted in the current message.
                // Used to convert @Name back to @phone when sending.
                this.mentionInsertions = {};

                // We'll hook into Quill's text-change from the existing handler
                // and also add a keydown listener for navigation
                const editorEl = document.querySelector('#messageInput .ql-editor');
                if (editorEl) {
                    editorEl.addEventListener('keydown', (e) => this.handleMentionKeydown(e));
                }

                // Close dropdown when clicking outside
                document.addEventListener('click', (e) => {
                    const dropdown = document.getElementById('mentionDropdown');
                    if (dropdown && !dropdown.contains(e.target) && !e.target.closest('#messageInput')) {
                        this.closeMentionDropdown();
                    }
                });
            }

            /**
             * Called on every Quill text-change to check for @mention triggers.
             * Uses setTimeout(0) because getSelection() can return null during
             * the synchronous text-change callback before Quill settles the cursor.
             */
            checkMentionTrigger() {
                if (!this.isGroupChat || this.groupParticipantsList.length === 0) {
                    this.closeMentionDropdown();
                    return;
                }

                if (!quillEditor) return;

                // Defer to next tick so Quill has settled the selection
                setTimeout(() => {
                    this._checkMentionTriggerImpl();
                }, 0);
            }

            /** Internal implementation of the mention trigger check. */
            _checkMentionTriggerImpl() {
                if (!quillEditor) return;

                const selection = quillEditor.getSelection(true);
                if (!selection) {
                    this.closeMentionDropdown();
                    return;
                }

                const cursorPos = selection.index;
                const text = quillEditor.getText(0, cursorPos);

                // Search backwards from cursor for the @ trigger
                let atIndex = -1;
                for (let i = text.length - 1; i >= 0; i--) {
                    const ch = text[i];
                    if (ch === '@') {
                        // Found @, check if it's at the start or preceded by whitespace/newline
                        if (i === 0 || /[\s\n]/.test(text[i - 1])) {
                            atIndex = i;
                        }
                        break;
                    }
                    // If we encounter a space/newline before finding @, stop looking
                    if (ch === '\n') break;
                }

                if (atIndex === -1) {
                    this.closeMentionDropdown();
                    return;
                }

                // Extract query text after @
                const query = text.substring(atIndex + 1);

                // If query is too long (> 30 chars), it's probably not a mention
                if (query.length > 30) {
                    this.closeMentionDropdown();
                    return;
                }

                // Collect phones already mentioned (from our insertions map)
                const alreadyMentioned = new Set(Object.values(this.mentionInsertions || {}));

                // Filter participants by query AND exclude already-mentioned ones
                const lowerQuery = query.toLowerCase();
                const filtered = this.groupParticipantsList.filter(p => {
                    if (alreadyMentioned.has(p.phone)) return false;
                    const nameMatch = p.name && p.name.toLowerCase().includes(lowerQuery);
                    const phoneMatch = p.phone && p.phone.includes(query);
                    return nameMatch || phoneMatch;
                });

                this.mentionState.active = true;
                this.mentionState.triggerIndex = atIndex;
                this.mentionState.query = query;
                this.mentionState.filteredList = filtered;

                // Reset selection if it's out of bounds
                if (this.mentionState.selectedIndex >= filtered.length) {
                    this.mentionState.selectedIndex = 0;
                }

                this.renderMentionDropdown(filtered);
            }

            /**
             * Render the mention dropdown with the filtered participants list.
             */
            renderMentionDropdown(participants) {
                const dropdown = document.getElementById('mentionDropdown');
                const list = document.getElementById('mentionDropdownList');
                if (!dropdown || !list) return;

                if (participants.length === 0) {
                    dropdown.style.display = 'none';
                    return;
                }

                list.innerHTML = participants.map((p, index) => {
                    const initials = this.getInitials(p.name);
                    const isActive = index === this.mentionState.selectedIndex;
                    const adminBadge = p.is_admin ? '<span class="mention-admin-badge">Admin</span>' : '';

                    return `<div class="mention-dropdown-item ${isActive ? 'active' : ''}"
                                data-index="${index}"
                                data-phone="${this.escapeHtml(p.phone)}"
                                data-name="${this.escapeHtml(p.name)}">
                        <div class="mention-avatar">${initials}</div>
                        <div class="mention-info">
                            <div class="mention-name">${this.escapeHtml(p.name)}</div>
                            <div class="mention-phone">+${this.escapeHtml(p.phone)}</div>
                        </div>
                        ${adminBadge}
                    </div>`;
                }).join('');

                dropdown.style.display = 'block';

                // Attach click handlers
                list.querySelectorAll('.mention-dropdown-item').forEach(item => {
                    item.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const phone = item.getAttribute('data-phone');
                        const name = item.getAttribute('data-name');
                        this.insertMention(phone, name);
                    });

                    item.addEventListener('mouseenter', () => {
                        const idx = parseInt(item.getAttribute('data-index'));
                        this.mentionState.selectedIndex = idx;
                        list.querySelectorAll('.mention-dropdown-item').forEach((el, i) => {
                            el.classList.toggle('active', i === idx);
                        });
                    });
                });

                // Scroll active item into view
                const activeItem = list.querySelector('.mention-dropdown-item.active');
                if (activeItem) {
                    activeItem.scrollIntoView({ block: 'nearest' });
                }
            }

            /**
             * Handle keyboard events for the mention dropdown.
             */
            handleMentionKeydown(e) {
                if (!this.mentionState || !this.mentionState.active) return;

                const { filteredList, selectedIndex } = this.mentionState;

                switch (e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        e.stopPropagation();
                        this.mentionState.selectedIndex = (selectedIndex + 1) % Math.max(filteredList.length, 1);
                        this.renderMentionDropdown(filteredList);
                        break;

                    case 'ArrowUp':
                        e.preventDefault();
                        e.stopPropagation();
                        this.mentionState.selectedIndex = (selectedIndex - 1 + filteredList.length) % Math.max(filteredList.length, 1);
                        this.renderMentionDropdown(filteredList);
                        break;

                    case 'Enter':
                    case 'Tab':
                        if (filteredList.length > 0) {
                            e.preventDefault();
                            e.stopPropagation();
                            e.stopImmediatePropagation();
                            const selected = filteredList[selectedIndex];
                            if (selected) {
                                this.insertMention(selected.phone, selected.name);
                            }
                        }
                        break;

                    case 'Escape':
                        e.preventDefault();
                        this.closeMentionDropdown();
                        break;
                }
            }

            /**
             * Insert the selected mention into the Quill editor.
             * Displays @Name in the editor for readability.
             * The name→phone mapping is stored so we can convert back to @phone when sending.
             */
            insertMention(phone, name) {
                if (!quillEditor || this.mentionState.triggerIndex < 0) return;

                const { triggerIndex, query } = this.mentionState;

                // Delete the @query text
                const deleteLength = 1 + query.length; // @ + query
                quillEditor.deleteText(triggerIndex, deleteLength, 'user');

                // Determine display text: use name if available, fall back to phone
                const displayName = (name && name !== phone) ? name : phone;
                const mentionText = `@${displayName} `;
                quillEditor.insertText(triggerIndex, mentionText, 'user');

                // Track the name→phone mapping for conversion when sending
                if (!this.mentionInsertions) this.mentionInsertions = {};
                this.mentionInsertions[displayName] = phone;

                // Move cursor after the inserted mention
                quillEditor.setSelection(triggerIndex + mentionText.length, 0, 'user');

                this.closeMentionDropdown();
            }

            /**
             * Close and reset the mention dropdown.
             */
            closeMentionDropdown() {
                const dropdown = document.getElementById('mentionDropdown');
                if (dropdown) dropdown.style.display = 'none';

                if (this.mentionState) {
                    this.mentionState.active = false;
                    this.mentionState.triggerIndex = -1;
                    this.mentionState.query = '';
                    this.mentionState.selectedIndex = 0;
                    this.mentionState.filteredList = [];
                }
            }

            updateChatHeader(conversation) {
                // Batch DOM updates for better performance
                const contactName = document.getElementById('contactName');
                const contactChannel = document.getElementById('contactChannel');
                const contactPhoneEmail = document.getElementById('contactPhoneEmail');
                const aiFollowupToggle = document.getElementById('aiFollowupToggle');
                const aiConversationToggle = document.getElementById('aiConversationToggle');
                const avatarImg = document.getElementById('contactAvatar');
                const avatarPlaceholder = document.getElementById('avatarPlaceholder');

                // Store client ID (null for group chats)
                this.activeConversationClientId = conversation.is_group_chat ? null : conversation.contact.id;

                // Update contact name: prefer saved contact names over numeric identifiers
                const displayName = this.getConversationDisplayName(conversation);
                const displayId = !conversation.is_group_chat
                    ? (conversation.contact.client_id ? conversation.contact.client_id + ' | ' : conversation.contact.lead_id ? conversation.contact.lead_id + '|' : '')
                    : '';
                if (contactName) contactName.textContent = `${displayId}${displayName}`;

                // Update contact channel
                if (contactChannel) contactChannel.textContent = conversation.channel.short_code;

                // Update phone/email display: show participants count for groups, phone/email for individual chats
                if (contactPhoneEmail) {
                    if (conversation.is_group_chat) {
                        // For group chats, show participant count
                        const participantsCount = conversation.participants_count || 0;
                        contactPhoneEmail.innerHTML = `<i class="mdi mdi-account-group text-primary"></i> ${participantsCount} ${participantsCount === 1 ? 'participant' : 'participants'}`;
                    } else {
                        // For individual chats, show phone/email
                        // Filter out placeholder emails from Periskope
                        const isValidEmail = conversation.contact.email &&
                            !conversation.contact.email.includes('@periskope.placeholder');

                        const phoneDisplay = conversation.contact.phone
                            ? `<i class="mdi mdi-whatsapp text-success"></i> ${formatWhatsAppNumber(conversation.contact.phone)}`
                            : '';
                        const emailDisplay = isValidEmail
                            ? `${phoneDisplay ? ' | ' : ''}<i class="mdi mdi-email"></i> ${conversation.contact.email}`
                            : '';
                        contactPhoneEmail.innerHTML = phoneDisplay + emailDisplay;
                    }
                }

                // Check if conversation is archived
                const isArchived = conversation.status === 'archived';

                // Update toggles - hide if archived
                if (aiFollowupToggle) {
                    if (isArchived) {
                        aiFollowupToggle.closest('.form-check').style.display = 'none';
                    } else {
                        aiFollowupToggle.closest('.form-check').style.display = 'block';
                        aiFollowupToggle.checked = conversation.contact.ai_followup;
                    }
                }
                if (aiConversationToggle) {
                    if (isArchived) {
                        aiConversationToggle.closest('.form-check').style.display = 'none';
                    } else {
                        aiConversationToggle.closest('.form-check').style.display = 'block';
                        aiConversationToggle.checked = conversation.contact.is_ai_active;
                    }
                }

                // Show/hide unarchive button, info button, AI summary button, group info button, and dropdown menu based on archived status
                const unarchiveBtn = document.getElementById('unarchiveBtn');
                const conversationInfoBtn = document.getElementById('conversationInfoBtn');
                const groupInfoBtn = document.getElementById('groupInfoBtn');
                const aiSummaryBtn = document.getElementById('aiSummaryBtn');
                const dropdownMenu = aiFollowupToggle ? aiFollowupToggle.closest('.btn-group') : null;

                if (unarchiveBtn) {
                    unarchiveBtn.style.display = isArchived ? 'inline-block' : 'none';
                }
                if (conversationInfoBtn) {
                    conversationInfoBtn.style.display = isArchived ? 'none' : 'inline-block';
                }
                // Show Group Info button only for Periskope group chats and when not archived
                if (groupInfoBtn) {
                    groupInfoBtn.style.display = (!isArchived && conversation.is_group_chat && isPeriskopeConversation(conversation)) ? 'inline-block' : 'none';
                }
                if (aiSummaryBtn) {
                    aiSummaryBtn.style.display = isArchived ? 'none' : 'inline-block';
                }
                if (dropdownMenu) {
                    dropdownMenu.style.display = isArchived ? 'none' : 'inline-block';
                }

                // Update contact info (phone/email for individual chats, participants count for groups)
                if (contactPhoneEmail) {
                    if (conversation.is_group_chat) {
                        // For group chats, show participant count
                        const participantsCount = conversation.participants_count || 0;
                        contactPhoneEmail.innerHTML = `<i class="mdi mdi-account-group text-primary"></i> ${participantsCount} ${participantsCount === 1 ? 'participant' : 'participants'}`;
                    } else {
                        // For individual chats, show phone/email
                        // Filter out placeholder emails from Periskope
                        const isValidEmail = conversation.contact.email &&
                            !conversation.contact.email.includes('@periskope.placeholder');

                        let phoneEmailText = '';
                        if (conversation.contact.phone && isValidEmail) {
                            phoneEmailText = conversation.contact.phone + ' | ' + conversation.contact.email;
                        } else if (conversation.contact.phone) {
                            phoneEmailText = conversation.contact.phone;
                        } else if (isValidEmail) {
                            phoneEmailText = conversation.contact.email;
                        }
                        // Only update if we have valid content to display
                        if (phoneEmailText) {
                            contactPhoneEmail.textContent = phoneEmailText;
                        } else {
                            contactPhoneEmail.textContent = '';
                        }
                    }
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

                // Don't show message input area here - it will be shown/hidden by updateAssignmentUI
                // based on archived status and assignment status
                // document.getElementById('messageInputArea').style.display = 'block';

                // Hide welcome container and show messages container
                document.getElementById('welcomeContainer')?.classList.add('d-none');
                document.getElementById('messagesContainer')?.classList.remove('d-none');
            }

            clearChatInterface() {
                // Clear global conversation ID for notification system
                window.activeConversationId = null;

                // Hide chat header, message input, and indicators
                document.getElementById('chatHeader').style.display = 'none';
                document.getElementById('messageInputArea').style.display = 'none';
                const assignBtn = document.getElementById('assignToMeBtn');
                if (assignBtn) assignBtn.style.display = 'none';
                const assignBtnMobile = document.getElementById('assignToMeBtnMobile');
                if (assignBtnMobile) assignBtnMobile.style.display = 'none';
                const readOnlyIndicator = document.getElementById('readOnlyIndicator');
                if (readOnlyIndicator) readOnlyIndicator.style.display = 'none';
                const groupLeftIndicator = document.getElementById('groupLeftIndicator');
                if (groupLeftIndicator) groupLeftIndicator.style.display = 'none';
                const telegramDeletedIndicator = document.getElementById('telegramDeletedIndicator');
                if (telegramDeletedIndicator) telegramDeletedIndicator.style.display = 'none';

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

                // Join a general channel to listen for all conversation updates
                this.conversationListChannel = window.Echo.private('conversation-list')
                    .listen('.ConversationUpdated', (e) => {
                        console.log('ConversationUpdated event received:', e);
                        // Update conversation in the sidebar list
                        this.updateConversationInList(e.conversation);
                        // Sync message statuses from Chatwoot (for WhatsApp delivery/read statuses) only for whatsapp channel
                        if (e.conversation.channel.type == 'whatsapp') {
                            setTimeout(() => {
                                this.syncMessageStatuses(e.conversation.id);
                            }, 3000);
                        }

                        // Real-time group membership update:
                        // If this is the active conversation, check if org_is_member changed
                        // (handles remove from group / re-add to group scenarios)
                        if (this.activeConversation == e.conversation.id && typeof e.conversation.org_is_member !== 'undefined') {
                            const previousOrgIsMember = this.orgIsMember;
                            this.orgIsMember = e.conversation.org_is_member;

                            if (previousOrgIsMember !== this.orgIsMember) {
                                console.log('🔄 [conversation-list] Group membership status changed:', previousOrgIsMember, '→', this.orgIsMember);
                                this.updateGroupLeftIndicator();
                                // Re-check assignment UI to properly show/hide message input
                                this.checkAssignmentStatus(e.conversation.id);
                            }
                        }
                    })
                    .listen('.ConversationMessageSent', (e) => {
                        console.log('ConversationMessageSent event received:', e);
                        // Update conversation preview and unread count
                        this.updateConversationInList(e.conversation);
                    })
                    .listen('.ConversationAssignmentChanged', (e) => {
                        // NEW: Handle assignment changes (assistant added/removed)
                        console.log('ConversationAssignmentChanged event received:', e);
                        this.handleAssignmentChanged(e);
                    })
                    .listen('.ConversationOwnershipTransferred', (e) => {
                        // NEW: Handle ownership transfer
                        console.log('ConversationOwnershipTransferred event received:', e);
                        this.handleOwnershipTransferred(e);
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
                    $(".channel-tabs-container").hide();
                    // // Scroll to top so main app header hides and chat fills full screen
                    setTimeout(() => {
                        window.scrollTo({
                            top: 200,
                            behavior: 'smooth'
                        });
                    }, 100);

                } else {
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

                        this.addMessageToUI(e.message);
                        // ✅ FIX: Update 24-hour window notification for incoming messages
                        if (e.message?.message_type === 'incoming') {
                            console.log('📱 Incoming message received - updating 24-hour window notification');
                            // Update the conversation's last_incoming_message_at in the local conversations array
                            const conversation = this.conversations.find(c => c.id == conversationId);
                            if (conversation) {
                                conversation.last_incoming_message_at = e.message.created_at;
                                // Update the 24-hour window notification in real-time
                                update24HourWindowNotification(conversation);
                            }
                        }
                    })
                    .listen('.ConversationUpdated', (e) => {
                        console.log('ConversationUpdated event received for conversation:', e);
                        // Update the time and unread in the sidebar item
                        this.updateConversationListMeta(conversationId, e.conversation);

                        // If this is the active conversation, update the chat header (especially for group name updates)
                        if (this.activeConversation == conversationId) {
                            this.updateChatHeader(e.conversation);

                            // Refresh participants list for @mentions if it's a group chat
                            if (e.conversation.is_group_chat) {
                                this.fetchGroupParticipantsMap(conversationId);
                            }

                            // Real-time group membership update:
                            // When org phone is removed from or re-added to a group,
                            // instantly update the UI (show/hide "Cannot send messages" banner + message input)
                            if (typeof e.conversation.org_is_member !== 'undefined') {
                                const previousOrgIsMember = this.orgIsMember;
                                this.orgIsMember = e.conversation.org_is_member;

                                if (previousOrgIsMember !== this.orgIsMember) {
                                    console.log('🔄 [private-channel] Group membership status changed:', previousOrgIsMember, '→', this.orgIsMember);
                                    this.updateGroupLeftIndicator();
                                    // Re-check assignment UI to properly show/hide message input
                                    this.checkAssignmentStatus(conversationId);
                                }
                            }
                        }
                    })
                    .listen('.MessageDeleted', (e) => {
                        console.log('🗑️ MessageDeleted event received:', e);

                        // Update the message UI to show deleted placeholder
                        this.updateMessageToDeleted(
                            e.messageId,
                            e.deletedByName,
                            e.deletedAt
                        );

                        // Refresh conversation list to update last message preview
                        this.loadConversations(this.currentChannel);
                    })
                    .error((error) => {
                        console.error(`Error joining private-conversation.${conversationId} channel:`, error);
                    });
                this.privateChannelConversationId = conversationId;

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
                this.presenceChannelConversationId = conversationId;
            }

            leaveRealtimeChannels() {
                if (!window.Echo) return;
                if (this.privateChannel) {
                    window.Echo.leave(`private-conversation.${this.privateChannelConversationId}`);
                    this.privateChannel = null;
                    this.privateChannelConversationId = null;
                }
                if (this.presenceChannel) {
                    window.Echo.leave(`presence-conversation.${this.presenceChannelConversationId}`);
                    this.presenceChannel = null;
                    this.presenceChannelConversationId = null;
                }
                this.hideTyping();
            }

            openAiSummary() {
                $('#aiSummaryModal').modal('show');
                document.getElementById('aiSummaryContent').innerHTML =
                    '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading AI summary...</div>';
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
                    body: JSON.stringify({
                        checked
                    })
                });
                let data = await response.json();
                if (data.success) {
                    document.getElementById('aiFollowupToggle').checked = data.ai_followup;
                    this.showTemporaryMessage('AI Followup ' + (data.ai_followup ? 'activated' : 'deactivated') +
                        ' successfully', 'success');
                } else {
                    this.showTemporaryMessage('Failed to ' + (checked ? 'activate' : 'deactivate') + ' AI Followup',
                        'error');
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
                    body: JSON.stringify({
                        checked
                    })
                });

                let data = await response.json();
                if (data.success) {
                    document.getElementById('aiConversationToggle').checked = data.is_ai_active;
                    this.showTemporaryMessage('AI Conversation ' + (data.is_ai_active ? 'activated' : 'deactivated') +
                        ' successfully', 'success');
                } else {
                    this.showTemporaryMessage('Failed to ' + (checked ? 'activate' : 'deactivate') + ' AI Conversation',
                        'error');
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
                        body: JSON.stringify({
                            is_ai_active: checked
                        })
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
                        this.showTemporaryMessage('Failed to update global AI setting: ' + (data.error ||
                            'Unknown error'), 'error');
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

                // Conversation Info button
                document.getElementById('conversationInfoBtn')?.addEventListener('click', () => {
                    openConversationInfoModal();
                });

                // Group Info button
                document.getElementById('groupInfoBtn')?.addEventListener('click', () => {
                    openGroupInfoModal();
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
                        else if (target === '#favorites') this.setFilter('favorites');
                        else if (target === '#owned') this.setFilter('owned'); // NEW
                        else if (target === '#assisting') this.setFilter('assisting'); // NEW
                        else if (target === '#unassigned') this.setFilter('unassigned');
                        else if (target === '#unread') this.setFilter('unread');
                        else if (target === '#missed') this.setFilter('missed');
                        else if (target === '#archived') this.setFilter('archived');
                        else if (target === '#all') this.setFilter('all');
                    }
                });

                // Note: Search event listeners are now handled by SearchManager

                document.getElementById('sendButton').addEventListener('click', () => this.sendMessage());

                // Smart Scroll: Track if user is at the bottom
                const messagesContainer = document.getElementById('messagesContainer');
                if (messagesContainer) {
                    messagesContainer.addEventListener('scroll', () => {
                        const threshold = 100; // pixels from bottom
                        this.isUserAtBottom = messagesContainer.scrollHeight - messagesContainer.scrollTop - messagesContainer.clientHeight < threshold;
                    });
                }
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

            canViewUnassignedConversations() {
                return this.chatPermissions?.can_view_unassigned || this.chatPermissions?.is_super_admin || false;
            }

            isConversationAssignedToCurrentUser(conversationData) {
                if (!conversationData || !this.currentUserId) {
                    return false;
                }

                const ownerId = conversationData.owner_id ?? conversationData.assigned_agent_id ?? null;
                const assistants = Array.isArray(conversationData.assistants) ? conversationData.assistants : [];

                return ownerId === this.currentUserId || assistants.some(a => a.id === this.currentUserId);
            }

            isConversationUnassignedForCurrentUser(conversationData) {
                if (!conversationData) {
                    return false;
                }

                const ownerId = conversationData.owner_id ?? conversationData.assigned_agent_id ?? null;
                const assistants = Array.isArray(conversationData.assistants) ? conversationData.assistants : [];

                return !ownerId && assistants.length === 0;
            }

            shouldTrackRealtimeConversation(conversationData) {
                if (!conversationData) {
                    return false;
                }

                if (this.isConversationAssignedToCurrentUser(conversationData)) {
                    return true;
                }

                return this.isConversationUnassignedForCurrentUser(conversationData) && this.canViewUnassignedConversations();
            }

            syncFilterTabVisibility() {
                const unassignedTab = document.getElementById('unassigned-tab');
                const unassignedTabItem = unassignedTab ? unassignedTab.closest('.nav-item') : null;
                const canViewUnassigned = this.canViewUnassignedConversations();

                if (unassignedTabItem) {
                    unassignedTabItem.style.display = canViewUnassigned ? '' : 'none';
                }

                if (!canViewUnassigned && this.currentFilter === 'unassigned') {
                    this.currentFilter = 'mine';
                    this.updateFilterTabUI('mine');
                }
            }

            async setFilter(filter) {
                if (filter === 'unassigned' && !this.canViewUnassignedConversations()) {
                    filter = 'mine';
                }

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
                this.isGroupChat = false;
                this.orgPhone = null;
                this.orgIsMember = true;
                this.groupParticipantsMap = {};
                this.groupParticipantsList = [];
                // this.leaveRealtimeChannels();
                this.clearChatInterface();

                // ✅ FIX: Clear 24-hour window notification when switching filter tabs
                const notification = document.getElementById('whatsappWindowNotification');
                if (notification) {
                    notification.style.display = 'none';
                }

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
                // Check 'conv', 'conversation' and 'conversation_id' for backwards compatibility
                return urlParams.get('conv') || urlParams.get('conversation') || urlParams.get('conversation_id');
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
                    body: JSON.stringify({
                        typing
                    })
                });

                if (typing) {
                    clearTimeout(this.typingTimeout);
                    this.typingTimeout = setTimeout(() => {
                        this.isTyping = false;
                        fetch(`/conversations/api/conversation/${this.activeConversation}/typing`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .content
                            },
                            body: JSON.stringify({
                                typing: false
                            })
                        });
                    }, 1200);
                }
            }

            toggleTyping(e) {
                if (!e.typing) {
                    this.hideTyping();
                    return;
                }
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

                // if (this.isSendingMessage) {
                //     this.showTemporaryMessage('Message is being sent. Please wait for it to complete before sending another.', 'warning');
                //     console.log('⚠️ Duplicate send prevented');

                //     return;
                // }

                // Finalize any live formatting before sending
                if (liveFormattingMode) {
                    deactivateLiveFormatting();
                }

                // Get content from Quill editor
                let htmlContent = getQuillHTML();
                let textContent = getQuillText();

                // Get current conversation to check channel type (for signature and validation)
                const conversation = this.conversations.find(c => c.id == this.activeConversation);
                const channelType = (conversation?.channel?.type || 'web').toLowerCase();

                // Check if this is a Periskope channel (for signature)
                const configuration = conversation?.channel?.configuration || conversation?.configuration || {};
                const integrationSource = (conversation?.integration_source || '').toLowerCase();
                const isPeriskope =
                    integrationSource === 'periskope' ||
                    channelType.includes('peri') ||
                    configuration.integration === 'periskope' ||
                    configuration.periskope_identifier ||
                    configuration.periskope_account_id;

                // Add signature for Periskope chats (group or single)
                if (isPeriskope && this.currentUserName && (textContent && textContent.trim() || selectedFiles.length > 0)) {
                    const signature = `-- ${this.currentUserName}`;

                    if (textContent && textContent.trim()) {
                        // Only append if not already present
                        if (!textContent.includes(signature)) {
                            textContent = textContent.trim() + '\n' + signature;
                            if (htmlContent.includes('</p>')) {
                                // Append inside the last paragraph to avoid margin gaps
                                htmlContent = htmlContent.trim().replace(/<\/p>$/, `<br><span class="periskope-signature">${signature}</span></p>`);
                            } else {
                                htmlContent = htmlContent.trim() + `<br><span class="periskope-signature">${signature}</span>`;
                            }
                        }
                    } else if (selectedFiles.length > 0) {
                        // Image only, add signature as caption
                        if (!textContent.includes(signature)) {
                            textContent = signature;
                            htmlContent = `<p><span class="periskope-signature">${signature}</span></p>`;
                        }
                    }
                }

                // ✅ FIX: Validate character count before sending (count without trimming)
                if (textContent) {
                    const fullText = quillEditor.getText();
                    const actualCharCount = fullText.length > 0 ? fullText.length - 1 :
                        0; // Subtract Quill's trailing newline

                    // Also check formatted content (HTML) length if it exceeds plain text significantly
                    const formattedLength = htmlContent ? htmlContent.length : actualCharCount;

                    if (actualCharCount > MAX_CHARACTER_LIMIT) {
                        this.showTemporaryMessage(
                            `Message exceeds ${MAX_CHARACTER_LIMIT} character limit. Current: ${actualCharCount} characters.`,
                            'error');
                        this.isSendingMessage = false;
                        if (sendButton) {
                            sendButton.disabled = false;
                            sendButton.innerHTML = '<i class="fa fa-paper-plane" aria-hidden="true"></i>';
                        }
                        return;
                    }

                    // ✅ NEW: Also validate formatted content length (HTML with tags)
                    if (formattedLength > MAX_CHARACTER_LIMIT) {
                        this.showTemporaryMessage(
                            `Message with formatting exceeds ${MAX_CHARACTER_LIMIT} character limit. Try removing some formatting or reducing text length.`,
                            'error');
                        this.isSendingMessage = false;
                        if (sendButton) {
                            sendButton.disabled = false;
                            sendButton.innerHTML = '<i class="fa fa-paper-plane" aria-hidden="true"></i>';
                        }
                        return;
                    }
                }

                // Allow sending if there's either a message or attachments
                if (!textContent && selectedFiles.length === 0) return;
                if (!this.activeConversation) return;

                this.isSendingMessage = true;
                if (sendButton) {
                    sendButton.disabled = true;
                    sendButton.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';
                }

                try {
                    // ✅ SMART ROUTING: Convert based on channel type
                    // BUT: Only convert if there's actual text content
                    let contentToSend = '';
                    if (textContent && textContent.trim()) {
                        // ✅ CRITICAL FIX: Correct parameter order (channelType, html)
                        contentToSend = convertForChannel(channelType, htmlContent);
                    } else if (selectedFiles.length > 0) {
                        // ✅ FIX: Image-only message - send empty content, not converted HTML
                        contentToSend = '';
                        console.log('📤 Image-only message - no text conversion');
                    } else {
                        contentToSend = htmlContent; // Fallback
                    }

                    // Determine content type based on attachments
                    let contentType = 'text';
                    const filesToUpload = [...selectedFiles]; // Clone for the fetch since UI will be cleared

                    if (filesToUpload.length > 0) {
                        const firstFile = filesToUpload[0];
                        if (firstFile.type.startsWith('image/')) {
                            contentType = 'image';
                        } else if (firstFile.type === 'application/pdf') {
                            contentType = 'file';
                        }
                    }

                    // --- OPTIMISTIC UI ---
                    const clientMsgId = 'cmsg_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                    const tempId = 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
                    const optimisticMessage = {
                        id: tempId,
                        client_msg_id: clientMsgId,
                        conversation_id: this.activeConversation,
                        message_type: 'outgoing',
                        content: textContent || '',
                        formatted_content: (textContent && textContent.trim()) ? htmlContent : '',
                        has_formatting: !!(textContent && textContent.trim()),
                        sender: {
                            name: (this.allConversations.find(c => c.id == this.activeConversation)?.assigned_agent_name) || 'Me',
                            type: 'agent'
                        },
                        sender_type: 'agent', // ✅ FIX: Add sender_type for canDeleteMessage check
                        sender_user_id: this.currentUserId, // ✅ FIX: Add sender_user_id for agent permission check
                        actual_sender_user_name: this.currentUserName, // CRM user name for multi-user attribution
                        status: 'pending',
                        parent_message_id: this.replyToMessageId, // Include reply reference in optimistic UI
                        quoted_message_payload: this.replyToMessageId ? this.buildQuotedPayloadForOptimistic(this.replyToMessageId) : null,
                        created_at: new Date().toISOString(),
                        attachments: filesToUpload.map(f => ({
                            file_type: f.type.startsWith('image/') ? 'image' : 'file',
                            preview_url: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
                            filename: f.name
                        }))
                    };

                    // Add to UI immediately
                    this.addMessageToUI(optimisticMessage);

                    // Clear UI elements immediately for instant feedback
                    if (typeof clearQuillEditor === 'function') clearQuillEditor();
                    if (typeof removeAttachment === 'function') removeAttachment();

                    if (sendButton) {
                        sendButton.disabled = false;
                        sendButton.innerHTML = '<i class="fa fa-paper-plane" aria-hidden="true"></i>';
                    }
                    // --- END OPTIMISTIC UI ---

                    // Use FormData if there are attachments, otherwise use JSON
                    let res;

                    if (filesToUpload.length > 0) { // Use the cloned filesToUpload for the actual fetch
                        // Send with FormData (for file uploads)
                        const formData = new FormData();
                        formData.append('content', contentToSend || ''); // Empty string for image-only
                        formData.append('content_type', contentType);
                        formData.append('client_msg_id', clientMsgId);
                        if (this.replyToMessageId) {
                            formData.append('parent_message_id', this.replyToMessageId);
                        }

                        // ✅ FIX: Only set has_formatting if there's actual text
                        if (textContent && textContent.trim()) {
                            formData.append('has_formatting', 'true');
                            formData.append('formatted_content', htmlContent || '');
                        } else {
                            formData.append('has_formatting', 'false');
                            formData.append('formatted_content', '');
                        }

                        formData.append('channel_type', channelType || '');

                        // Compress and append all selected files
                        for (let i = 0; i < filesToUpload.length; i++) {
                            let file = filesToUpload[i];

                            if (file.type.startsWith('image/')) {
                                const originalSize = file.size;
                                file = await compressImage(file);
                            }

                            formData.append('attachments[]', file);
                        }

                        res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });
                    } else {
                        // Send as JSON (text only - no attachments)
                        const requestBody = {
                            content: contentToSend,
                            content_type: contentType,
                            client_msg_id: clientMsgId,
                            has_formatting: !!(textContent && textContent.trim()), // Only true if there's text
                            formatted_content: (textContent && textContent.trim()) ? htmlContent : '',
                            channel_type: channelType,
                            parent_message_id: this.replyToMessageId
                        };

                        res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify(requestBody)
                        });
                    }

                    const data = await res.json();

                    if (data.success) {
                        // Clear reply state
                        this.cancelReply();
                        // ✅ Periskope multi-message: show text + each attachment as separate messages
                        if (data.periskope_multi_message && data.periskope_messages && data.periskope_messages.length > 0) {
                            // Replace the optimistic message with the first message (text or first attachment)
                            this.updateMessageInUI(tempId, data.periskope_messages[0]);

                            // Add remaining messages (individual attachments) as new message bubbles
                            for (let i = 1; i < data.periskope_messages.length; i++) {
                                const msg = data.periskope_messages[i];
                                msg.conversation_id = this.activeConversation; // Required by addMessageToUI
                                this.addMessageToUI(msg);
                            }
                        } else if (data.message) {
                            // Regular single message — UPDATE in-place to avoid blinking
                            this.updateMessageInUI(tempId, data.message);
                        }

                        // Clear draft after sending
                        this.clearDraft(this.activeConversation);

                        // Hide formatting toolbar and reset state
                        const toolbar = document.getElementById('formattingToolbar');
                        if (toolbar) toolbar.style.display = 'none';
                        isFormattingToolbarVisible = false;

                        // Deactivate any live formatting
                        liveFormattingMode = null;
                        formatStartPosition = null;
                        document.querySelectorAll('.format-btn').forEach(btn => btn.classList.remove('active'));
                        // WebSocket will also deliver to other users
                    } else {
                        // Remove optimistic message on failure
                        const tempMessageElement = document.querySelector(`[data-message-id="${tempId}"]`);
                        if (tempMessageElement) tempMessageElement.remove();

                        // Restore editor content if it failed?
                        // For now just alert and let them try again.
                        this.isSendingMessage = false;
                        // Handle different error types
                        if (data.org_left_group) {
                            // Org phone was removed from the group — immediately update UI
                            this.orgIsMember = false;
                            this.updateGroupLeftIndicator();
                            this.showNotification(data.error, 'error');
                            // Hide message input and show the group-left banner
                            this.checkAssignmentStatus(this.activeConversation);
                        } else if (data.requires_assignment) {
                            this.showNotification(data.error, 'warning');
                            // Re-evaluate assignment state instead of forcing the button visible.
                            this.checkAssignmentStatus(this.activeConversation);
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
                            this.showTemporaryMessage('Failed to send message: ' + (data.error || 'Unknown error'),
                                'error');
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

            getInitials(name) {
                if (!name) return 'U';

                // If the name is numeric (like a phone number or ID), return 'U'
                // This addresses the "numeric identifiers" issue
                if (/^\+?\d+$/.test(name.trim().replace(/\s/g, ''))) {
                    return 'U';
                }

                const parts = name.trim().split(/\s+/);
                if (parts.length >= 2) {
                    return (parts[0][0] || '').toUpperCase() + (parts[1][0] || '').toUpperCase();
                } else if (parts.length === 1 && parts[0].length >= 2) {
                    // If it's a single word like "Jordan", take first two letters
                    // This would return "JO" for "Jordan"
                    return parts[0].substring(0, 2).toUpperCase();
                }
                return (parts[0][0] || 'U').toUpperCase();
            }


            /**
             * Generate a consistent color for a group sender name (for sender labels).
             * Uses a hash of the name to pick from a palette of distinct colors.
             */
            getGroupSenderColor(name) {
                const colors = [
                    '#1b5e20', '#0d47a1', '#b71c1c', '#4a148c', '#e65100',
                    '#006064', '#880e4f', '#33691e', '#1a237e', '#bf360c',
                    '#004d40', '#311b92', '#f57f17', '#01579b', '#827717',
                    '#3e2723', '#263238', '#c62828', '#ad1457', '#6a1b9a',
                ];
                if (!name) return colors[0];
                let hash = 0;
                for (let i = 0; i < name.length; i++) {
                    hash = name.charCodeAt(i) + ((hash << 5) - hash);
                }
                return colors[Math.abs(hash) % colors.length];
            }

            /**
             * Escape HTML special characters to prevent XSS
             */
            escapeHtml(text) {
                if (!text) return '';
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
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

            /* ---------- Soft Delete Message Methods ---------- */

            /**
             * Check if current user can delete a message
             */
            canDeleteMessage(message) {
                const userRole = this.currentUserRole;
                const userId = this.currentUserId;

                // Cannot delete incoming messages
                if (message.message_type === 'incoming') {
                    return false;
                }

                // Cannot delete system messages
                if (['system', 'bot', 'AI Assistant'].includes(message.sender_type)) {
                    return false;
                }

                // SuperAdmin can delete any message
                if (userRole === 'super_admin') {
                    return true;
                }

                // Admin can delete any message in their channels
                if (userRole === 'admin') {
                    return true;
                }

                // Agent can only delete their own messages (use actual_sender_user_id if available)
                if (userRole === 'agent') {
                    return (message.actual_sender_user_id || message.sender_user_id) === userId;
                }

                return false;
            }

            /**
             * Show delete confirmation modal
             */
            showDeleteConfirmation(messageId) {
                const modal = document.getElementById('deleteMessageModal');
                modal.dataset.messageId = messageId;

                // Disable the delete button to prevent multiple clicks
                // const deleteButton = document.querySelector(`[data-message-id="${messageId}"] .message-delete-btn`);
                // if (deleteButton) {
                //     deleteButton.disabled = true;
                //     deleteButton.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';
                //     deleteButton.style.opacity = '0.6';
                // }

                const bootstrapModal = new bootstrap.Modal(modal);

                // Re-enable button when modal is hidden (cancelled)
                modal.addEventListener('hidden.bs.modal', () => {
                    if (deleteButton) {
                        deleteButton.disabled = false;
                        deleteButton.innerHTML = '<i class="mdi mdi-delete-outline"></i>';
                        deleteButton.style.opacity = '1';
                    }
                }, { once: true });

                bootstrapModal.show();
            }

            /**
             * Delete a message
             */
            async deleteMessage(messageId) {
                try {
                    const response = await fetch(`/conversations/api/messages/${messageId}/delete`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Update UI immediately
                        this.updateMessageToDeleted(messageId, result.deleted_by, result.deleted_at);

                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('deleteMessageModal'));
                        if (modal) modal.hide();

                        // Show success notification
                        showNotification('Message deleted successfully', 'success');

                        // Refresh conversation list to update last message preview
                        await this.loadConversations(this.currentChannel);
                    } else {
                        // Re-enable the delete button on failure
                        // const deleteButton = document.querySelector(`[data-message-id="${messageId}"] .message-delete-btn`);
                        // if (deleteButton) {
                        //     deleteButton.disabled = false;
                        //     deleteButton.innerHTML = '<i class="mdi mdi-delete-outline"></i>';
                        //     deleteButton.style.opacity = '1';
                        // }

                        showNotification(result.error || 'Failed to delete message', 'error');
                    }
                } catch (error) {
                    console.error('Delete message error:', error);
                    showNotification('Failed to delete message', 'error');
                }
            }

            /**
             * Update message UI to show deleted placeholder
             */
            updateMessageToDeleted(messageId, deletedByName, deletedAt) {
                const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
                if (!messageElement) return;

                const isCurrentUser = deletedByName === 'You' || deletedByName === this.currentUserName;
                const displayName = isCurrentUser ? 'You' : deletedByName;

                messageElement.innerHTML = `
                                <div class="message-avatar">${messageElement.querySelector('.message-avatar')?.innerHTML || 'U'}</div>
                                <div class="message-content">
                                    <div class="deleted-message-placeholder">
                                        <i class="mdi mdi-delete-outline"></i>
                                        <span>${displayName} deleted this message<span class="deleted-timestamp"> • ${this.formatTime(deletedAt)}</span></span>
                                    </div>
                                </div>
                            `;

                messageElement.classList.add('deleted-message');
            }

            /* ---------- End Soft Delete Message Methods ---------- */

            /**
             * NEW: Render assignment information (owner + assistants)
             */
            renderAssignmentInfo(conversation, isOwner, isAssistant, isUnassigned) {
                if (isUnassigned) {
                    return ''; // No assignment info for unassigned conversations
                }

                // If assigned to someone else (not me), show who
                if (!isOwner && !isAssistant && conversation.owner) {
                    return `<small class="assigned-agent">
                                    <i class="mdi mdi-account"></i>
                                    <span class="badge badge-sm bg-secondary assigned-owner-badge" title="Owner: ${conversation.owner.name}"><span class="assigned-agent-text">Owner: ${conversation.owner.name}</span></span>
                                    ${conversation.assistants && conversation.assistants.length > 0 ?
                            `<span class="badge badge-sm bg-info assigned-assistant-count-badge" title="+${conversation.assistants.length} assistant${conversation.assistants.length > 1 ? 's' : ''}"><span class="assigned-agent-text">+${conversation.assistants.length} assistant${conversation.assistants.length > 1 ? 's' : ''}</span></span>`
                            : ''
                        }
                                </small>`;
                }

                // If I'm the owner or assistant, show my role
                let myRole = '';
                if (isOwner) {
                    myRole = `<span class="badge badge-sm bg-success"><i class="mdi mdi-star"></i> Owner</span>`;
                } else if (isAssistant) {
                    myRole = `<span class="badge badge-sm bg-info"><i class="mdi mdi-account-multiple"></i> Assistant</span>`;
                }

                // Show other assistants if I'm the owner
                let othersInfo = '';
                if (isOwner && conversation.assistants && conversation.assistants.length > 0) {
                    othersInfo = `<span class="badge badge-sm bg-info">${conversation.assistants.length} assistant${conversation.assistants.length > 1 ? 's' : ''}</span>`;
                } else if (isAssistant && conversation.owner) {
                    // If I'm an assistant, show owner's name
                    othersInfo = `<small class="text-muted">Owner: ${conversation.owner.name}</small>`;
                }

                return `<small class="assigned-agent">${myRole} ${othersInfo}</small>`;
            }

            /**
             * Render attachments for a message - WhatsApp style
             */
            renderAttachments(attachments) {
                if (!attachments || attachments.length === 0) {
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
                            const imageUrl = attachment.preview_url || attachment.download_url || attachment
                                .url;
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

                        // Check if it's an audio file
                        const isAudio = attachment.is_audio ||
                            attachment.file_type === 'audio' ||
                            (attachment.mime_type && attachment.mime_type.startsWith('audio/')) ||
                            /\.(mp3|wav|ogg|m4a|aac|opus)$/i.test(attachment.filename || '');

                        if (isVideo) {
                            // Video attachment - show video player with controls
                            const videoUrl = attachment.download_url
                                || attachment.preview_url
                                || attachment.url
                                || attachment.file_url
                                || attachment.data_url;
                            const downloadUrl = attachment.download_url
                                || attachment.preview_url
                                || attachment.url
                                || attachment.file_url
                                || attachment.data_url;
                            const filename = attachment.filename || 'video.mp4';

                            if (videoUrl && videoUrl !== 'null' && videoUrl !== 'undefined') {
                                html += `
                                        <div class="attachment-item attachment-video">
                                            <a href="${downloadUrl}"
                                               class="attachment-video-download-btn"
                                               download="${filename}"
                                               aria-label="Download video">
                                                <i class="mdi mdi-download"></i>
                                            </a>
                                            <div class="attachment-link">
                                                <video class="attachment-video-player" controls preload="metadata" playsinline>
                                                    <source src="${videoUrl}" type="${attachment.mime_type || 'video/mp4'}">
                                                    ${(attachment.mime_type === 'video/quicktime' || (attachment.filename && attachment.filename.toLowerCase().endsWith('.mov'))) ? `<source src="${videoUrl}" type="video/mp4">` : ''}
                                                    Your browser does not support the video tag.
                                                </video>
                                            </div>
                                        </div>
                                    `;
                            } else {
                                // No valid video URL - show as file attachment
                                console.warn('⚠️ No valid video URL found for:', attachment.filename);
                                const fallbackDownloadUrl = downloadUrl || '#';
                                const fallbackFilename = attachment.filename || 'Video';
                                const fileSize = attachment.file_size_formatted || 'Unknown size';
                                html += `
                                        <div class="attachment-item attachment-file">
                                            <div class="attachment-link" onclick="window.open('${fallbackDownloadUrl}', '_blank')">
                                                <div class="attachment-icon-wrapper">
                                                    <i class="mdi mdi-video attachment-icon"></i>
                                                </div>
                                                <div class="attachment-file-info">
                                                    <div class="attachment-file-name">${fallbackFilename}</div>
                                                    <div class="attachment-file-size">${fileSize}</div>
                                                </div>
                                            </div>
                                        </div>
                                    `;
                            }
                        } else if (isAudio) {
                            // Audio attachment - show audio player with controls
                            const audioUrl = attachment.download_url
                                || attachment.preview_url
                                || attachment.url
                                || attachment.file_url
                                || attachment.data_url;
                            const filename = attachment.filename || 'audio.mp3';
                            const fileSize = attachment.file_size_formatted || this.formatFileSize(attachment.file_size) || 'Unknown size';

                            if (audioUrl && audioUrl !== 'null' && audioUrl !== 'undefined') {
                                html += `
                                        <div class="attachment-item attachment-audio">
                                            <audio class="attachment-audio-player" controls preload="metadata">
                                                <source src="${audioUrl}" type="${attachment.mime_type || 'audio/mpeg'}">
                                                Your browser does not support the audio tag.
                                            </audio>
                                            <div class="attachment-audio-info">
                                                <span>${filename}</span>

                                            </div>
                                        </div>
                                    `;
                            } else {
                                // Fallback to file attachment if no URL
                                console.warn('⚠️ No valid audio URL found for:', attachment.filename);
                                html += `
                                        <div class="attachment-item attachment-file">
                                            <div class="attachment-link" onclick="window.open('${audioUrl || '#'}', '_blank')">
                                                <div class="attachment-icon-wrapper">
                                                    <i class="mdi mdi-music attachment-icon"></i>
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
                            const imageUrl = attachment.preview_url
                                || attachment.download_url
                                || attachment.url
                                || attachment.file_url
                                || attachment.data_url;
                            const downloadLink = attachment.download_url
                                || attachment.preview_url
                                || attachment.url
                                || attachment.file_url
                                || attachment.data_url;

                            if (imageUrl && imageUrl !== 'null' && imageUrl !== 'undefined') {
                                html += `
                                        <div class="attachment-item attachment-image"
                                             data-image-src="${imageUrl}"
                                             data-image-filename="${attachment.filename}">
                                            <button type="button" 
                                                    class="attachment-image-download-btn" 
                                                    title="Download"
                                                    onclick="event.stopPropagation(); downloadImage('${imageUrl}', '${attachment.filename}')">
                                                <i class="mdi mdi-download"></i>
                                            </button>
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
                            switch (fileExt) {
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
                            const displayName = attachment.filename.length > 35 ?
                                attachment.filename.substring(0, 32) + '...' :
                                attachment.filename;

                            const downloadUrl = attachment.download_url || attachment.preview_url || attachment
                                .url || '#';

                            html += `
                                    <div class="attachment-item attachment-file">
                                        <div class="attachment-link" style="cursor: pointer;"
                                             onclick="downloadImage('${downloadUrl}', '${attachment.filename}')">
                                            <div class="attachment-icon-wrapper">
                                                <i class="mdi mdi-${icon} attachment-icon ${iconClass}"></i>
                                            </div>
                                            <div class="attachment-info">
                                                <span class="attachment-name" title="${attachment.filename}">${displayName}</span>
                                                <span class="attachment-size">${attachment.file_size_formatted || this.formatFileSize(attachment.file_size)}</span>
                                            </div>
                                            <i class="mdi mdi-download attachment-download-icon"></i>
                                        </div>
                                    </div>
                                `;
                        }
                    } catch (error) {
                        console.error('❌ Error rendering attachment:', error, attachment);
                        // Continue with next attachment - don't break the entire message list
                    }
                });

                html += '</div>';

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
                        tooltip = typeof errorDetails.external_error === 'string' ?
                            errorDetails.external_error :
                            JSON.stringify(errorDetails.external_error);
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

            /**
             * NEW: Handle replying to a message
             */
            replyToMessage(messageId) {
                console.log('↩️ Replying to message:', messageId);
                const message = this.currentMessages.find(m => m.id == messageId);
                if (!message) return;

                this.replyToMessageId = messageId;

                // Update UI
                const preview = document.getElementById('replyPreview');
                const sender = document.getElementById('replyPreviewSender');
                const text = document.getElementById('replyPreviewText');

                if (preview && sender && text) {
                    const senderName = (message.message_type === 'incoming' ? (message.group_sender_name || message.sender?.name) : 'You') || 'Unknown';
                    sender.textContent = senderName;

                    // Get content to display
                    let content = message.content || '';
                    if (!content && message.attachments && message.attachments.length > 0) {
                        const first = message.attachments[0];
                        content = first.file_type === 'image' ? 'Photo' : (first.file_type === 'video' ? 'Video' : 'File');
                    }

                    text.textContent = content;
                    preview.style.display = 'flex';

                    // Focus editor
                    if (window.quillEditor) {
                        window.quillEditor.focus();
                    }
                }
            }

            /**
             * NEW: Build a simplified payload for optimistic UI quoted message
             */
            buildQuotedPayloadForOptimistic(messageId) {
                const message = this.currentMessages.find(m => m.id == messageId);
                if (!message) return null;

                return {
                    sender_name: (message.message_type === 'incoming' ? (message.group_sender_name || message.sender?.name) : 'You') || 'Unknown',
                    content: message.content || '',
                    media_type: message.attachments && message.attachments.length > 0 ? message.attachments[0].file_type : null
                };
            }

            /**
             * NEW: Cancel current reply
             */
            cancelReply() {
                console.log('❌ Cancelling reply');
                this.replyToMessageId = null;
                const preview = document.getElementById('replyPreview');
                if (preview) {
                    preview.style.display = 'none';
                }
            }

            /**
             * NEW: Render quoted message within a message bubble
             */
            renderQuotedMessage(message) {
                const parentId = message.parent_message_id;
                const quotedPayload = message.quoted_message_payload;

                if (!parentId && !quotedPayload) return '';

                // Try to find parent message in current messages
                let parentMessage = this.currentMessages.find(m => m.id == parentId);

                // If not found but we have payload, use that
                let senderName = 'Unknown';
                let content = '';
                let mediaType = null;

                if (parentMessage) {
                    senderName = (parentMessage.message_type === 'incoming' ? (parentMessage.group_sender_name || parentMessage.sender?.name) : 'You') || 'Unknown';
                    content = parentMessage.content || '';
                    if (!content && parentMessage.attachments && parentMessage.attachments.length > 0) {
                        const first = parentMessage.attachments[0];
                        mediaType = first.file_type;
                    }
                } else if (quotedPayload) {
                    // Use payload from Periskope/WhatsApp
                    try {
                        const payload = typeof quotedPayload === 'string' ? JSON.parse(quotedPayload) : quotedPayload;
                        senderName = payload.sender_name || payload.sender || 'Unknown';
                        content = payload.content || payload.body || payload.text || '';
                        mediaType = payload.media_type || payload.type;
                        if (mediaType === 'chat') mediaType = null;
                    } catch (e) {
                        console.error('Error parsing quoted payload:', e);
                        senderName = 'Original Message';
                        content = 'Click to view';
                    }
                } else {
                    // We have an ID but no message or payload yet
                    return `<div class="quoted-message" onclick="window.conversationChat.scrollToMessage('${parentId || ''}')">
                        <div class="quoted-message-sender">Original Message</div>
                        <div class="quoted-message-text">Click to view original message</div>
                    </div>`;
                }

                let mediaHtml = '';
                if (mediaType) {
                    const icon = mediaType === 'image' ? 'mdi-camera' : (mediaType === 'video' ? 'mdi-video' : 'mdi-file-document');
                    const label = mediaType.charAt(0).toUpperCase() + mediaType.slice(1);
                    mediaHtml = `<div class="quoted-message-media"><i class="mdi ${icon}"></i> ${label}</div>`;
                    if (!content) content = label;
                }

                return `
                    <div class="quoted-message" onclick="window.conversationChat.scrollToMessage('${parentId || ''}')">
                        <div class="quoted-message-sender">${this.escapeHtml(senderName)}</div>
                        <div class="quoted-message-text">${this.escapeHtml(content)}</div>
                        ${mediaHtml}
                    </div>
                `;
            }

            /**
             * NEW: Scroll to a specific message in the chat
             */
            scrollToMessage(messageId) {
                if (!messageId || messageId === 'null' || messageId === 'undefined' || messageId === '') {
                    console.warn('Cannot scroll to message: Invalid ID', messageId);
                    return;
                }
                
                const element = document.querySelector(`[data-message-id="${messageId}"]`);
                if (element) {
                    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    element.classList.add('highlight-message');
                    setTimeout(() => element.classList.remove('highlight-message'), 2000);
                } else {
                    console.log('Message not found in DOM:', messageId);
                    // If message not found, it might be older and not loaded yet
                    if (typeof window.showToast === 'function') {
                        window.showToast('Original message is not loaded in current view.', 'info');
                    }
                }
            }

            addMessageToUI(message) {
                if (!this.activeConversation || this.activeConversation != message.conversation_id) return;
                const container = document.getElementById('messagesContainer');

                // 1. Prevent duplicate messages - check if exact ID already exists
                const existingMessage = container.querySelector(`[data-message-id="${message.id}"]`);
                if (existingMessage) {
                    console.log('Message already exists in UI, updating in place:', message.id);
                    this.updateMessageInUI(message.id, message);
                    return;
                }

                // Update currentMessages state
                if (!this.currentMessages.find(m => m.id == message.id)) {
                    this.currentMessages.push(message);
                    // Ensure chronological order after push (though websocket should be latest)
                    this.currentMessages.sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
                }

                // 2. Check for Optimistic UI matching (if WebSocket arrives BEFORE fetch response)
                // Only attempt matching for REAL messages (coming from WebSocket/API), NOT for new optimistic messages
                const isOptimisticIncoming = String(message.id).startsWith('temp_');
                
                if (message.message_type === 'outgoing' && !isOptimisticIncoming) {
                    // Look for any pending message in the CURRENT conversation
                    let pendingMsg = null;

                    // A. Try matching by client_msg_id (most reliable)
                    if (message.client_msg_id) {
                        pendingMsg = container.querySelector(`.message-item.outgoing[data-message-status="pending"][data-client-msg-id="${message.client_msg_id}"]`);

                    }

                    // B. Fallback to first pending message (only if no client_msg_id was provided or matched)
                    if (!pendingMsg && !message.client_msg_id) {
                        pendingMsg = container.querySelector('.message-item.outgoing[data-message-status="pending"]');
                    }

                    if (pendingMsg) {
                        const existingId = pendingMsg.getAttribute('data-message-id');
                        // Only update if it's actually different (e.g. transitioning from temp to real)
                        if (existingId != message.id) {
                            console.log('🔄 [v2] WebSocket matched with existing bubble, updating:', existingId, '->', message.id);
                            this.updateMessageInUI(existingId, message);
                            return;
                        } else {
                            console.log('🔄 [v2] WebSocket matched with already-updated bubble, skipping creation');
                            this.updateMessageInUI(message.id, message);
                            return;
                        }
                    }
                }

                // Check if we need a date separator for this new message
                const messageDate = new Date(message.created_at);
                const istDate = new Date(messageDate.toLocaleString('en-US', {
                    timeZone: 'Asia/Kolkata'
                }));
                const dateString = istDate.toDateString();

                // Get all date separators and find the last one
                const allSeparators = container.querySelectorAll('.date-separator');
                const lastSeparator = allSeparators.length > 0 ? allSeparators[allSeparators.length - 1] : null;
                const lastDateText = lastSeparator ? lastSeparator.querySelector('.date-separator-text').textContent
                    .trim() : null;

                // Check if we need a new date separator
                const today = new Date(new Date().toLocaleString('en-US', {
                    timeZone: 'Asia/Kolkata'
                }));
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
                let messageContent = parseFormattedText(contentToDisplay, message.has_formatting || false, message.message_type === 'outgoing');
                messageContent = this.renderSpecialMessageContent(message, messageContent);

                // Resolve @mentions: replace @<phone> with saved contact name
                if (this.isGroupChat) {
                    messageContent = this.resolveMentions(messageContent);
                }

                // Render attachments if present
                // ✅ FIX: Check BOTH keys for compatibility (attachments OR uploaded_attachments)
                let attachmentsHtml = '';
                const attachments = message.attachments || message.uploaded_attachments || [];

                if (attachments && attachments.length > 0) {
                    attachmentsHtml = this.renderAttachments(attachments);
                } else {
                    console.log('⚠️ DIAGNOSTIC (addMessageToUI): No attachments found in either key');
                }

                // For group chats, build sender label above message bubble (real-time messages)
                let groupSenderLabel = '';
                if (this.isGroupChat && message.message_type === 'incoming') {
                    const senderDisplayName = formatWhatsAppNumber(message.group_sender_name || message.sender?.name) || 'Unknown';
                    const senderPhone = message.group_sender_phone || '';
                    const senderColor = this.getGroupSenderColor(senderDisplayName);
                    groupSenderLabel = `<div class="group-sender-name" style="color: ${senderColor};">
                        <span class="sender-name-text">${this.escapeHtml(senderDisplayName)}</span>
                    </div>`;
                }

                let crmSenderLabel = '';
                if (this.isGroupChat && message.message_type === 'outgoing' && message.actual_sender_user_name) {
                    const crmColor = this.getGroupSenderColor(message.actual_sender_user_name);
                    crmSenderLabel = `<div class="group-sender-name crm-sender" style="color: ${crmColor};">
                        <span class="sender-name-text">${this.escapeHtml(message.actual_sender_user_name)}</span>
                        <span class="crm-badge">CRM</span>
                    </div>`;
                }

                const rtAvatarName = message.message_type === 'incoming'
                    ? (this.isGroupChat ? (message.group_sender_name || message.sender?.name) : message.sender?.name) || 'Unknown'
                    : (message.actual_sender_user_name || message.sender?.name || 'Unknown');

                // Render quoted message if present
                let quotedMessageHtml = '';
                if (message.parent_message_id || message.quoted_message_payload) {
                    quotedMessageHtml = this.renderQuotedMessage(message);
                }

                // Add reply button
                const replyButtonHtml = `<button class="message-reply-btn" title="Reply" onclick="window.conversationChat.replyToMessage('${message.id}')">
                    <i class="mdi mdi-reply"></i>
                </button>`;

                const clientMsgIdAttr = message.client_msg_id ? `data-client-msg-id="${message.client_msg_id}"` : '';
                html += `
                            <div class="message-item ${message.message_type}" data-message-id="${message.id}" data-message-status="${messageStatus}" ${clientMsgIdAttr}>
                                <div class="message-avatar">${this.getInitials(rtAvatarName)}</div>
                                <div class="message-content">
                                    ${groupSenderLabel}
                                ${crmSenderLabel}
                                <div class="message-bubble">
                                    ${quotedMessageHtml}
                                    ${attachmentsHtml}
                                    ${messageContent ? `<div class="message-text">${messageContent}</div>` : ''}
                                    <div class="message-time">
                                        ${this.formatTime(message.created_at)}
                                        ${message.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus, message.error_details) : ''}
                                    </div>
                                </div>
                                ${replyButtonHtml}
                            </div>
                        </div>`;

                container.insertAdjacentHTML('beforeend', html);

                // Smart Scroll: Only scroll if user is already at bottom or it's an outgoing message
                if (this.isUserAtBottom || message.message_type === 'outgoing') {
                    container.scrollTop = container.scrollHeight;

                    // ✅ FIX: Scroll to bottom after images and videos load in the new message
                    requestAnimationFrame(() => {
                        this.scrollToBottomAfterMediaLoads(container, true);
                    });
                }
            }

            /**
             * NEW: Update an existing message in the UI (e.g., transition from optimistic to real)
             * This eliminates the "blink" caused by removing and re-adding elements.
             */
            updateMessageInUI(tempId, newMessage) {
                console.log('🔄 updateMessageInUI called with tempId:', tempId, 'newMessage.id:', newMessage.id);
                let element = document.querySelector(`[data-message-id="${tempId}"]`);

                // If not found by tempId, maybe it was already updated to real ID by a WebSocket event?
                if (!element && newMessage.id) {
                    element = document.querySelector(`[data-message-id="${newMessage.id}"]`);
                    if (element) {
                        console.log('🔄 Message already updated to real ID, updating content only:', newMessage.id);
                    }
                }
                
                // Still not found? Try matching by client_msg_id as a final resort
                if (!element && newMessage.client_msg_id) {
                    element = document.querySelector(`[data-client-msg-id="${newMessage.client_msg_id}"]`);
                    if (element) {
                        console.log('🔄 Message found via client_msg_id:', newMessage.client_msg_id);
                    }
                }

                if (!element) {
                    console.log('❌ Element not found for tempId:', tempId, 'realId:', newMessage.id, 'cmsgId:', newMessage.client_msg_id, '- falling back to addMessageToUI');
                    // If not found, just add it as a new message (fallback)
                    this.addMessageToUI(newMessage);
                    return;
                }

                // Update ID and Status
                element.setAttribute('data-message-id', newMessage.id);
                if (newMessage.client_msg_id) {
                    element.setAttribute('data-client-msg-id', newMessage.client_msg_id);
                }
                const messageStatus = newMessage.status || (newMessage.message_type === 'outgoing' ? 'sent' : null);
                element.setAttribute('data-message-status', messageStatus);

                // Update currentMessages state
                const index = this.currentMessages.findIndex(m => m.id == tempId || m.id == newMessage.id);
                if (index !== -1) {
                    this.currentMessages[index] = { ...this.currentMessages[index], ...newMessage };
                }

                // Update bubble content in-place
                const messageBubble = element.querySelector('.message-bubble');
                if (messageBubble) {
                    const messageStatus = newMessage.status || (newMessage.message_type === 'outgoing' ? 'sent' : null);
                    const contentToDisplay = newMessage.formatted_content || newMessage.content;
                    let messageContent = parseFormattedText(contentToDisplay, newMessage.has_formatting || false, newMessage.message_type === 'outgoing');
                    messageContent = this.renderSpecialMessageContent(newMessage, messageContent);

                    // Resolve @mentions: replace @<phone> with saved contact name
                    if (this.isGroupChat) {
                        messageContent = this.resolveMentions(messageContent);
                    }
                    const attachments = newMessage.attachments || newMessage.uploaded_attachments || [];
                    let attachmentsHtml = '';
                    if (attachments && attachments.length > 0) {
                        attachmentsHtml = this.renderAttachments(attachments);
                    }

                    // Render quoted message if present
                    let quotedMessageHtml = '';
                    if (newMessage.parent_message_id || newMessage.quoted_message_payload) {
                        quotedMessageHtml = this.renderQuotedMessage(newMessage);
                    }

                    messageBubble.innerHTML = `${quotedMessageHtml}${attachmentsHtml}${messageContent ? `<div class="message-text">${messageContent}</div>` : ''}<div class="message-time">${this.formatTime(newMessage.created_at)}${newMessage.message_type === 'outgoing' ? this.getMessageStatusIcon(messageStatus, newMessage.error_details) : ''}</div>`;

                    // Update or add reply button
                    let replyBtn = element.querySelector('.message-reply-btn');
                    if (replyBtn) {
                        replyBtn.setAttribute('onclick', `window.conversationChat.replyToMessage('${newMessage.id}')`);
                    } else {
                        const newReplyBtn = document.createElement('button');
                        newReplyBtn.className = 'message-reply-btn';
                        newReplyBtn.title = 'Reply';
                        newReplyBtn.onclick = () => window.conversationChat.replyToMessage(newMessage.id);
                        newReplyBtn.innerHTML = '<i class="mdi mdi-reply"></i>';
                        element.querySelector('.message-content').appendChild(newReplyBtn);
                    }
                }

                // ✅ FIX: Update delete button onclick handler with real message ID
                // const deleteButton = element.querySelector('.message-delete-btn');
                // if (deleteButton && this.canDeleteMessage(newMessage)) {
                //     console.log('🔄 Updating delete button onclick from temp to real ID:', tempId, '->', newMessage.id);
                //     deleteButton.setAttribute('onclick', `window.conversationChat.showDeleteConfirmation('${newMessage.id}')`);
                // }
            }

            async assignConversationToMe() {
                if (!this.activeConversation) return;

                try {
                    const response = await fetch(
                        `/conversations/api/conversation/${this.activeConversation}/assign-to-me`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content')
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
                        }

                        // Re-apply current filter to immediately update the view (DRY - no API call)
                        this.applyFilter(this.currentFilter);

                        // Refresh assignment status for message input
                        await this.checkAssignmentStatus(this.activeConversation);

                        // UPDATED: Also update owner_id and owner for new assignment system
                        if (conv && data.conversation) {
                            conv.owner_id = data.conversation.owner_id;
                            conv.owner = data.conversation.owner;
                            conv.is_user_owner = true;
                        }
                    } else {
                        this.showNotification('Failed to assign conversation: ' + data.error, 'error');
                    }
                } catch (error) {
                    console.error('Error assigning conversation:', error);
                    this.showNotification('Error assigning conversation', 'error');
                }
            }

            /**
             * NEW: Get assignable agents for a conversation
             */
            async getAssignableAgents(conversationId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/assignable-agents`, {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });

                    const data = await response.json();
                    if (data.success) {
                        return data.agents;
                    } else {
                        console.error('Failed to get assignable agents:', data.error);
                        return [];
                    }
                } catch (error) {
                    console.error('Error getting assignable agents:', error);
                    return [];
                }
            }

            /**
             * NEW: Get current conversation assignments
             */
            async getConversationAssignments(conversationId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/assignments`, {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    });

                    const data = await response.json();
                    if (data.success) {
                        return data;
                    } else {
                        console.error('Failed to get conversation assignments:', data.error);
                        return null;
                    }
                } catch (error) {
                    console.error('Error getting conversation assignments:', error);
                    return null;
                }
            }

            /**
             * NEW: Assign owner to conversation
             */
            async assignOwner(conversationId, userId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/assign-owner`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ agent_id: userId })
                    });

                    const data = await response.json();
                    if (data.success) {
                        this.showNotification('Owner assigned successfully!', 'success');

                        // Update local conversation data
                        const conv = this.allConversations.find(c => c.id == conversationId);
                        if (conv && data.conversation) {
                            conv.owner_id = data.conversation.owner_id;
                            conv.owner = data.conversation.owner;
                            conv.is_user_owner = data.conversation.owner_id === this.currentUserId;
                        }

                        this.applyFilter(this.currentFilter);
                        return true;
                    } else {
                        this.showNotification('Failed to assign owner: ' + data.error, 'error');
                        return false;
                    }
                } catch (error) {
                    console.error('Error assigning owner:', error);
                    this.showNotification('Failed to assign owner', 'error');
                    return false;
                }
            }

            /**
             * NEW: Add assistant to conversation
             */
            async addAssistant(conversationId, userId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/add-assistant`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ agent_id: userId })
                    });

                    const data = await response.json();
                    if (data.success) {
                        this.showNotification('Assistant added successfully!', 'success');

                        // Update local conversation data
                        const conv = this.allConversations.find(c => c.id == conversationId);
                        if (conv && data.conversation) {
                            conv.assistants = data.conversation.assistants;
                            conv.is_user_assistant = data.conversation.assistants.some(a => a.id === this.currentUserId);
                        }

                        this.applyFilter(this.currentFilter);
                        return true;
                    } else {
                        this.showNotification('Failed to add assistant: ' + data.error, 'error');
                        return false;
                    }
                } catch (error) {
                    console.error('Error adding assistant:', error);
                    this.showNotification('Failed to add assistant', 'error');
                    return false;
                }
            }

            /**
             * NEW: Remove assistant from conversation
             */
            async removeAssistant(conversationId, userId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/remove-assistant`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ agent_id: userId })
                    });

                    const data = await response.json();
                    if (data.success) {
                        this.showNotification('Assistant removed successfully!', 'success');

                        // Update local conversation data
                        const conv = this.allConversations.find(c => c.id == conversationId);
                        if (conv && data.conversation) {
                            conv.assistants = data.conversation.assistants;
                            conv.is_user_assistant = data.conversation.assistants.some(a => a.id === this.currentUserId);
                        }

                        this.applyFilter(this.currentFilter);
                        return true;
                    } else {
                        this.showNotification('Failed to remove assistant: ' + data.error, 'error');
                        return false;
                    }
                } catch (error) {
                    console.error('Error removing assistant:', error);
                    this.showNotification('Failed to remove assistant', 'error');
                    return false;
                }
            }

            /**
             * NEW: Transfer ownership of conversation
             */
            async transferOwnership(conversationId, newOwnerId, keepOldOwnerAsAssistant) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/transfer-ownership`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            new_owner_id: newOwnerId,
                            old_owner_action: keepOldOwnerAsAssistant ? 'keep_as_assistant' : 'remove'
                        })
                    });

                    const data = await response.json();
                    if (data.success) {
                        this.showNotification('Ownership transferred successfully!', 'success');

                        // Update local conversation data
                        const conv = this.allConversations.find(c => c.id == conversationId);
                        if (conv && data.conversation) {
                            conv.owner_id = data.conversation.owner_id;
                            conv.owner = data.conversation.owner;
                            conv.assistants = data.conversation.assistants;
                            conv.is_user_owner = data.conversation.owner_id === this.currentUserId;
                            conv.is_user_assistant = data.conversation.assistants.some(a => a.id === this.currentUserId);
                        }

                        this.applyFilter(this.currentFilter);
                        return true;
                    } else {
                        this.showNotification('Failed to transfer ownership: ' + data.error, 'error');
                        return false;
                    }
                } catch (error) {
                    console.error('Error transferring ownership:', error);
                    this.showNotification('Failed to transfer ownership', 'error');
                    return false;
                }
            }

            async generateAiSummary() {
                if (!this.activeConversation) return;

                try {
                    const response = await fetch(`/conversations/${this.activeConversation}/ai-summary`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content')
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
                notification.className =
                    `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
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

                // Get channel_id from conversation data (root level or nested channel object)
                const conversationChannelId = conversationData.channel_id || conversationData.channel?.id;

                // If we're on a specific channel (not "All" channels which is 0),
                // check if this conversation belongs to the current channel
                if (this.currentChannel !== 0 && this.currentChannel !== null) {
                    // If conversation doesn't belong to current channel, skip update
                    if (conversationChannelId != this.currentChannel) {
                        console.log('Conversation channel mismatch - skipping update. Conversation channel:', conversationChannelId, 'Current channel:', this.currentChannel);
                        return;
                    }
                }

                // Update in allConversations array first
                const convIndex = this.allConversations.findIndex(c => c.id == conversationId);

                if (convIndex !== -1) {
                    const conv = this.allConversations[convIndex];
                    // Update existing conversation
                    if (conversationData.last_activity) conv.last_activity = conversationData.last_activity;
                    if (conversationData.last_activity_human_differ) conv.last_activity_human_differ = conversationData.last_activity_human_differ;
                    if (conversationData.last_message_at) conv.last_message_at = conversationData.last_message_at;
                    if (conversationData.last_message_type) conv.last_message_type = conversationData.last_message_type;
                    if (conversationData.preview) conv.preview = conversationData.preview;
                    if (typeof conversationData.unread_count !== 'undefined') {
                        // If this is the currently active conversation, mark it as read on server
                        if (this.activeConversation == conversationId) {
                            conv.unread_count = 0;
                            // Mark as read on server to prevent count accumulation
                            this.markConversationAsRead(conversationId);
                        } else {
                            conv.unread_count = conversationData.unread_count;
                        }
                    }

                    // Update assignment data (owner and assistants)
                    if (typeof conversationData.owner_id !== 'undefined') conv.owner_id = conversationData.owner_id;
                    if (conversationData.owner) conv.owner = conversationData.owner;
                    if (conversationData.assistants) conv.assistants = conversationData.assistants;
                    if (typeof conversationData.assigned_agents_count !== 'undefined') conv.assigned_agents_count = conversationData.assigned_agents_count;

                    // Update group chat fields
                    if (typeof conversationData.is_group_chat !== 'undefined') conv.is_group_chat = conversationData.is_group_chat;
                    if (conversationData.group_name) conv.group_name = conversationData.group_name;
                    if (conversationData.group_id) conv.group_id = conversationData.group_id;
                    if (typeof conversationData.participants_count !== 'undefined') conv.participants_count = conversationData.participants_count;
                    if (typeof conversationData.org_is_member !== 'undefined') conv.org_is_member = conversationData.org_is_member;

                    // Update contact name for group chats
                    if (conversationData.contact) {
                        if (!conv.contact) conv.contact = {};
                        if (conversationData.is_group_chat && conversationData.group_name) {
                            conv.contact.name = conversationData.group_name;
                        } else if (conversationData.contact.name) {
                            conv.contact.name = conversationData.contact.name;
                        }
                        if (conversationData.contact.phone) conv.contact.phone = conversationData.contact.phone;
                        if (conversationData.contact.email) conv.contact.email = conversationData.contact.email;
                    }

                    // Recalculate user roles based on new assignments
                    conv.is_user_owner = conv.owner_id === this.currentUserId;
                    conv.is_user_assistant = (conv.assistants || []).some(a => a.id === this.currentUserId);

                    // Legacy compatibility - still update old fields if present
                    if (conversationData.assigned_agent_id) conv.assigned_agent_id = conversationData.assigned_agent_id;
                    if (conversationData.assigned_agent_name) conv.assigned_agent_name = conversationData
                        .assigned_agent_name;
                    if (conversationData.priority) conv.priority = conversationData.priority;
                    if (conversationData.tags) conv.tags = conversationData.tags;
                    if (typeof conversationData.is_pinned !== 'undefined') conv.is_pinned = conversationData.is_pinned;
                    if (typeof conversationData.is_favorite !== 'undefined') conv.is_favorite = conversationData.is_favorite;
                    if (typeof conversationData.pinned_at !== 'undefined') conv.pinned_at = conversationData.pinned_at;
                    if (typeof conversationData.pinned_by !== 'undefined') conv.pinned_by = conversationData.pinned_by;

                    this.sortAllConversations();

                    // Re-apply current filter to update the view
                    this.applyFilter(this.currentFilter);
                } else {
                    console.log('New conversation detected, checking relevance for current user:', conversationId);

                    if (!this.shouldTrackRealtimeConversation(conversationData)) {
                        console.log('Skipping realtime reload for conversation not visible to current user:', conversationId);
                        return;
                    }

                    if (this.currentChannel === 0 || this.currentChannel === null || conversationChannelId == this.currentChannel) {
                        console.log('Relevant conversation detected for current user, reloading conversation list');
                        this.loadConversations(this.currentChannel).then(() => {
                            this.applyFilter(this.currentFilter);
                        });
                    } else {
                        console.log('Relevant conversation is outside current channel view - skipping. Conversation channel:', conversationChannelId, 'Current channel:', this.currentChannel);
                    }
                }
            }

            updateConversationListMeta(conversationId, payload) {
                if (!payload) return;

                // Update in allConversations array first
                const convIndex = this.allConversations.findIndex(c => c.id == conversationId);

                if (convIndex !== -1) {
                    const conv = this.allConversations[convIndex];

                    if (payload.last_activity) conv.last_activity = payload.last_activity;
                    if (payload.last_activity_human_differ) conv.last_activity_human_differ = payload.last_activity_human_differ;
                    if (payload.last_message_at) conv.last_message_at = payload.last_message_at;
                    if (payload.last_message_type) conv.last_message_type = payload.last_message_type;
                    if (payload.preview) conv.preview = payload.preview;
                    if (typeof payload.unread_count !== 'undefined') {
                        // If this is the currently active conversation, mark it as read on server
                        if (this.activeConversation == conversationId) {
                            conv.unread_count = 0;
                            // Mark as read on server to prevent count accumulation
                            this.markConversationAsRead(conversationId);
                        } else {
                            conv.unread_count = payload.unread_count;
                        }
                    }
                    if (typeof payload.is_pinned !== 'undefined') conv.is_pinned = payload.is_pinned;
                    if (typeof payload.is_favorite !== 'undefined') conv.is_favorite = payload.is_favorite;
                    if (typeof payload.pinned_at !== 'undefined') conv.pinned_at = payload.pinned_at;
                    if (typeof payload.pinned_by !== 'undefined') conv.pinned_by = payload.pinned_by;

                    this.sortAllConversations();
                }

                // Re-apply current filter to update the view (DRY - maintains filter consistency)
                this.applyFilter(this.currentFilter);
            }

            /**
             * NEW: Handle ConversationAssignmentChanged event (assistant added/removed)
             */
            handleAssignmentChanged(event) {
                const conversationId = event.conversation_id;
                const conversation = event.conversation;

                if (event.agent.id === this.currentUserId && event.action === 'removed') {
                    // Current user was removed. We must reload conversations to ensure
                    // we remove it if they lost access entirely.
                    this.loadConversations(this.currentChannel).then(() => {
                        this.applyFilter(this.currentFilter);
                        this.showNotification('You have been removed from this conversation', 'info');

                        // If they are currently viewing THIS conversation, clear it if it's no longer accessible
                        if (this.activeConversation == conversationId) {
                            if (!this.allConversations.find(c => c.id == conversationId)) {
                                this.activeConversation = null;
                                document.getElementById('chatInterface').style.display = 'none';
                                document.getElementById('emptyChatState').style.display = 'flex';
                            }
                        }
                    });
                    return; // Early return for removal logic
                }

                // Update conversation in allConversations array for others or for 'added'
                const conv = this.allConversations.find(c => c.id == conversationId);
                if (conv) {
                    // Update owner and assistants from conversation data if provided
                    if (conversation) {
                        conv.owner_id = conversation.owner_id;
                        conv.owner = conversation.owner;
                        conv.assistants = conversation.assistants || [];
                        conv.assigned_agents_count = conversation.assigned_agents_count;
                    }

                    // Recalculate user roles
                    conv.is_user_owner = conv.owner_id === this.currentUserId;
                    conv.is_user_assistant = conv.assistants.some(a => a.id === this.currentUserId);

                    // Show notification for 'added' if already loaded in memory
                    if (event.agent.id === this.currentUserId && event.action === 'added') {
                        const roleMsg = event.agent.role === 'owner' ? 'owner' : 'assistant';
                        this.showNotification(`You have been assigned as ${roleMsg} to this conversation`, 'success');
                    }

                    // Update filter counts and re-render
                    this.applyFilter(this.currentFilter);
                    return;
                }

                // If we get here, it wasn't in memory and the current user was added
                if (event.agent.id === this.currentUserId && event.action === 'added') {
                    const roleMsg = event.agent.role === 'owner' ? 'owner' : 'assistant';
                    this.loadConversations(this.currentChannel).then(() => {
                        this.applyFilter(this.currentFilter);
                        this.showNotification(`You have been assigned as ${roleMsg} to this conversation`, 'success');
                    });
                }
            }

            /**
             * NEW: Handle ConversationOwnershipTransferred event
             */
            handleOwnershipTransferred(event) {
                const conversationId = event.conversation_id;
                const conversation = event.conversation;

                // If current user is the OLD owner and they were completely removed (not kept as assistant)
                if (event.old_owner && event.old_owner.id === this.currentUserId && event.old_owner.action === 'remove') {
                    this.loadConversations(this.currentChannel).then(() => {
                        this.applyFilter(this.currentFilter);
                        this.showNotification('Ownership of this conversation has been transferred', 'info');

                        if (this.activeConversation == conversationId) {
                            if (!this.allConversations.find(c => c.id == conversationId)) {
                                this.activeConversation = null;
                                document.getElementById('chatInterface').style.display = 'none';
                                document.getElementById('emptyChatState').style.display = 'flex';
                            }
                        }
                    });
                    return; // Early return for old owner removal
                }

                // Update conversation in allConversations array
                const conv = this.allConversations.find(c => c.id == conversationId);
                if (conv && conversation) {
                    // Update owner and assistants
                    conv.owner_id = conversation.owner_id;
                    conv.owner = conversation.owner;
                    conv.assistants = conversation.assistants || [];
                    conv.is_user_owner = conversation.owner_id === this.currentUserId;
                    conv.is_user_assistant = conv.assistants.some(a => a.id === this.currentUserId);

                    // Show notification
                    if (event.new_owner.id === this.currentUserId) {
                        this.showNotification('You are now the owner of this conversation', 'success');
                    } else if (event.old_owner && event.old_owner.id === this.currentUserId) {
                        if (conv.is_user_assistant) {
                            this.showNotification('You are now an assistant on this conversation', 'info');
                        }
                    }

                    // Update filter counts and re-render
                    this.applyFilter(this.currentFilter);
                } else if (event.new_owner && event.new_owner.id === this.currentUserId) {
                    // If we get here, it wasn't in memory and the current user was made the new owner
                    this.loadConversations(this.currentChannel).then(() => {
                        this.applyFilter(this.currentFilter);
                        this.showNotification('You are now the owner of this conversation', 'success');
                    });
                }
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
                        this.applyFilter(this.currentFilter);
                    }
                } catch (e) {
                    /* non-blocking */
                }
            }

            showTemporaryMessage(message, type = 'success') {
                const existing = document.querySelector('.temporary-message');
                if (existing) existing.remove();

                const el = document.createElement('div');
                el.className = `temporary-message custom-toast custom-toast-${type}`;

                // Define icons and colors based on type
                const icons = {
                    success: 'check-circle',
                    error: 'alert-circle',
                    warning: 'alert',
                    info: 'information'
                };

                const icon = icons[type] || 'information';

                el.innerHTML = `
                                <div class="custom-toast-content">
                                    <div class="custom-toast-icon">
                                        <i class="mdi mdi-${icon}"></i>
                                    </div>
                                    <div class="custom-toast-message">${message}</div>
                                    <button type="button" class="custom-toast-close" onclick="this.parentElement.parentElement.remove()">
                                        <i class="mdi mdi-close"></i>
                                    </button>
                                </div>
                                <div class="custom-toast-progress"></div>
                            `;

                document.body.appendChild(el);

                // Add slide-in animation
                setTimeout(() => el.classList.add('show'), 10);

                // Auto-remove with fade-out animation
                setTimeout(() => {
                    el.classList.add('fade-out');
                    setTimeout(() => el.remove(), 300);
                }, 4000);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            window.conversationChat = new ConversationChat();

            // Note: Shared conversation link handling (conv, conversation, conversation_id parameters)
            // is now handled automatically in the init() flow via getTargetConversationFromURL()
            // which sets the filter to 'all' and auto-selects the conversation after data loads

            // Initialize date field type selector description
            const dateFieldSelect = document.getElementById('dateFieldType');
            if (dateFieldSelect && window.conversationFilters) {
                // Trigger initial description update
                window.conversationFilters.handleDateFieldTypeChange(dateFieldSelect.value);
            }

            // Initialize channel filter dropdown
            const channelFilterBtn = document.getElementById('channelFilterBtn');
            const channelFilterDropdown = document.getElementById('channelFilterDropdown');
            const closeChannelFilter = document.getElementById('closeChannelFilter');

            if (channelFilterBtn) {
                channelFilterBtn.addEventListener('click', () => {
                    if (channelFilterDropdown.style.display === 'none') {
                        // Load and show dropdown
                        window.conversationChat.loadCompaniesWithChannels();
                        channelFilterDropdown.style.display = 'block';
                    } else {
                        channelFilterDropdown.style.display = 'none';
                    }
                });
            }

            if (closeChannelFilter) {
                closeChannelFilter.addEventListener('click', () => {
                    channelFilterDropdown.style.display = 'none';
                });
            }

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.channel-filter-dropdown') && channelFilterDropdown) {
                    channelFilterDropdown.style.display = 'none';
                }
            });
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

        /**
         * Open conversation info modal
         */
        function openConversationInfoModal() {
            const modal = document.getElementById('conversationInfoModal');
            if (modal) {
                modal.classList.add('show');
            }
        }

        /**
         * Close conversation info modal
         */
        function closeConversationInfoModal() {
            const modal = document.getElementById('conversationInfoModal');
            if (modal) {
                modal.classList.remove('show');
            }
        }

        /**
         * Check whether conversation belongs to Periskope integration.
         */
        function isPeriskopeConversation(conversation) {
            if (!conversation) return false;

            const channelType = (conversation.channel_type || conversation.channel?.type || '').toLowerCase();
            const integrationSource = (conversation.integration_source || '').toLowerCase();
            const configuration = conversation.channel?.configuration || conversation.configuration || {};

            return (
                integrationSource === 'periskope' ||
                channelType.includes('peri') ||
                (configuration.integration || '').toLowerCase() === 'periskope' ||
                !!configuration.periskope_identifier ||
                !!configuration.periskope_account_id
            );
        }

        /**
         * Open group info modal and fetch participants
         */
        async function openGroupInfoModal() {
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No conversation selected', 'error');
                return;
            }

            const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
            if (!conversation || !conversation.is_group_chat) {
                showNotification('This is not a group chat', 'error');
                return;
            }

            if (!isPeriskopeConversation(conversation)) {
                showNotification('Group Info is available only for Periskope groups', 'error');
                return;
            }

            // Show modal
            const modal = document.getElementById('groupInfoModal');
            if (modal) {
                modal.classList.add('show');
            }

            // Set title
            const titleEl = document.getElementById('groupInfoTitle');
            if (titleEl) {
                titleEl.textContent = conversation.group_name || 'Group Info';
            }

            // Show loading
            document.getElementById('groupInfoLoading').style.display = 'flex';
            document.getElementById('groupInfoEmpty').style.display = 'none';
            document.getElementById('groupInfoParticipantsContainer').style.display = 'none';

            try {
                const response = await fetch(`{{ url('/conversations/api/conversation') }}/${conversationId}/group-participants?include_inactive=1`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });

                const data = await response.json();

                if (!data.success) {
                    throw new Error(data.error || 'Failed to fetch participants');
                }

                renderGroupInfoParticipants(data);
            } catch (error) {
                console.error('Error fetching group participants:', error);
                document.getElementById('groupInfoLoading').style.display = 'none';
                document.getElementById('groupInfoEmpty').style.display = 'block';
                document.getElementById('groupInfoEmpty').innerHTML = `
                        <i class="mdi mdi-alert-circle"></i>
                        <p>Failed to load participants.<br><small class="text-muted">${error.message}</small></p>
                    `;
            }
        }

        /**
         * Render group participants in the modal
         */
        function renderGroupInfoParticipants(data) {
            document.getElementById('groupInfoLoading').style.display = 'none';

            // Update summary
            document.getElementById('groupInfoMemberCount').textContent = `${data.active_count} active participant${data.active_count !== 1 ? 's' : ''}${data.total_count > data.active_count ? ` (${data.total_count - data.active_count} left)` : ''}`;
            document.getElementById('groupInfoGroupId').textContent = data.group_id ? `Group ID: ${data.group_id}` : '';

            // Check if current user is admin and show/hide add participant form
            const isAdmin = checkCurrentUserIsGroupAdmin();
            const addFormEl = document.getElementById('addGroupParticipantForm');
            if (addFormEl) {
                addFormEl.style.display = isAdmin ? 'block' : 'none';
                if (isAdmin) {
                    // Reset and load clients for the add participant form
                    if (typeof gpResetForm === 'function') gpResetForm();
                    if (typeof gpLoadClients === 'function') gpLoadClients();
                }
            }

            const participants = data.participants || [];
            if (participants.length === 0) {
                document.getElementById('groupInfoEmpty').style.display = 'block';
                return;
            }

            // Separate into admins, members, pending, and inactive
            const admins = participants.filter(p => p.is_active && p.is_admin && p.status === 'active');
            const members = participants.filter(p => p.is_active && !p.is_admin && p.status === 'active');
            const pending = participants.filter(p => p.is_active && p.status === 'pending');
            const inactive = participants.filter(p => !p.is_active);

            const adminListEl = document.getElementById('groupInfoAdminList');
            const memberListEl = document.getElementById('groupInfoMemberList');
            const inactiveListEl = document.getElementById('groupInfoInactiveList');
            const adminSectionEl = document.getElementById('groupInfoAdminSection');
            const memberSectionEl = document.getElementById('groupInfoMemberSection');
            const pendingSectionEl = document.getElementById('groupInfoPendingSection');
            const inactiveSectionEl = document.getElementById('groupInfoInactiveSection');

            // Clear previous content
            adminListEl.innerHTML = '';
            memberListEl.innerHTML = '';
            document.getElementById('groupInfoPendingList').innerHTML = '';
            inactiveListEl.innerHTML = '';

            // Render admin list
            if (admins.length > 0) {
                adminSectionEl.style.display = 'block';
                admins.forEach(p => adminListEl.appendChild(createParticipantElement(p)));
            } else {
                adminSectionEl.style.display = 'none';
            }

            // Render member list
            if (members.length > 0) {
                memberSectionEl.style.display = 'block';
                members.forEach(p => memberListEl.appendChild(createParticipantElement(p)));
            } else {
                memberSectionEl.style.display = 'none';
            }

            // Render pending list
            const pendingListEl = document.getElementById('groupInfoPendingList');
            if (pending.length > 0) {
                pendingSectionEl.style.display = 'block';
                pending.forEach(p => pendingListEl.appendChild(createParticipantElement(p)));
            } else {
                pendingSectionEl.style.display = 'none';
            }

            // Render inactive list
            if (inactive.length > 0) {
                inactiveSectionEl.style.display = 'block';
                inactive.forEach(p => inactiveListEl.appendChild(createParticipantElement(p)));
            } else {
                inactiveSectionEl.style.display = 'none';
            }

            document.getElementById('groupInfoParticipantsContainer').style.display = 'block';
        }

        /**
         * Create a participant DOM element
         */
        function createParticipantElement(participant) {
            const div = document.createElement('div');
            div.className = `participant-item${!participant.is_active ? ' inactive-participant' : ''}`;

            // Determine avatar class
            let avatarClass = 'member';
            if (!participant.is_active) avatarClass = 'inactive';
            else if (participant.is_admin) avatarClass = 'admin';
            else if (participant.is_internal) avatarClass = 'internal';

            // Get initials
            const displayName = participant.name || formatWhatsAppNumber(participant.phone) || '?';
            const initials = getParticipantInitials(displayName);

            // Format phone
            const phoneDisplay = formatWhatsAppNumber(participant.phone) || 'No phone';

            // Build badges
            let badges = '';
            if (participant.is_admin) {
                badges += '<span class="badge bg-danger">Admin</span>';
            }
            // if (participant.is_internal) {
            //     badges += '<span class="badge bg-success">Internal</span>';
            // }
            if (!participant.is_active) {
                badges += '<span class="badge bg-secondary">Left</span>';
            }
            if (participant.status === 'pending') {
                badges += '<span class="badge bg-warning text-dark">Pending</span>';
            }

            // Check if current user is admin to show action buttons
            const isAdmin = checkCurrentUserIsGroupAdmin();

            // Build action buttons
            let actionButtons = '';
            if (isAdmin && participant.is_active) {
                // Don't show actions for internal users (org members) or inactive users
                actionButtons = `
                    <div class="participant-actions">
                        ${!participant.is_admin ? `<button class="btn btn-sm btn-outline-warning" onclick="promoteToAdmin('${participant.phone}', '${escapeHtml(displayName)}')" title="Promote to Admin">
                            <i class="mdi mdi-shield-account"></i>
                        </button>` : `<button class="btn btn-sm btn-outline-warning" onclick="revokeAdmin('${participant.phone}', '${escapeHtml(displayName)}')" title="Revoke Admin">
                            <i class="mdi mdi-shield-off-outline"></i>
                        </button>`}
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromGroup('${participant.phone}', '${escapeHtml(displayName)}')" title="Remove from Group">
                            <i class="mdi mdi-account-remove"></i>
                        </button>
                    </div>
                `;
            }

            div.innerHTML = `
                    <div class="participant-avatar ${avatarClass}">${initials}</div>
                    <div class="participant-details">
                        <div class="participant-name">
                            ${escapeHtml(displayName)} ${badges}
                        </div>
                        <div class="participant-phone">
                            <i class="mdi mdi-phone"></i> ${escapeHtml(phoneDisplay)}
                        </div>
                    </div>
                ${actionButtons}
                `;

            return div;
        }

        /**
         * Get initials from a name or phone number
         */
        function getParticipantInitials(name) {
            if (!name) return '?';
            // If it's a phone number, return the last 2 digits
            if (/^[\+\d\s\-@.]+$/.test(name)) {
                const digits = name.replace(/\D/g, '');
                return digits.slice(-2) || '?';
            }
            // Otherwise return first letters of words
            const parts = name.trim().split(/\s+/);
            if (parts.length >= 2) {
                return (parts[0][0] + parts[1][0]).toUpperCase();
            }
            return name.substring(0, 2).toUpperCase();
        }

        /**
         * Escape HTML to prevent XSS
         */
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        /**
         * Close group info modal
         */
        function closeGroupInfoModal() {
            const modal = document.getElementById('groupInfoModal');
            if (modal) {
                modal.classList.remove('show');
            }
        }

        /**
         * NEW: Open assignment management modal
         */
        async function openAssignmentManagementModal(conversationId) {
            if (!conversationId) {
                conversationId = window.conversationChat?.activeConversation;
            }

            if (!conversationId) {
                showNotification('No conversation selected', 'error');
                return;
            }

            // Get current conversation data
            const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
            if (!conversation) {
                showNotification('Conversation not found', 'error');
                return;
            }

            // Open modal
            const modal = new bootstrap.Modal(document.getElementById('assignmentManagementModal'));
            modal.show();

            // Load current assignments and agents
            await loadAssignmentModalData(conversationId, conversation);
        }


        /**
         * NEW: Load assignment modal data
         */
        async function loadAssignmentModalData(conversationId, conversation) {
            const currentUserId = window.conversationChat.currentUserId;
            const userRole = window.conversationChat.currentUserRole; // FIXED: Was userRole, should be currentUserRole

            // Display current assignments
            const currentAssignmentsEl = document.getElementById('currentAssignmentsDisplay');
            let assignmentHTML = '';

            if (conversation.owner) {
                assignmentHTML += `
                                <div class="mb-2">
                                    <strong><i class="mdi mdi-star text-warning"></i> Owner:</strong>
                                    <span class="badge bg-success">${conversation.owner.name}</span>
                                    ${conversation.owner.email ? `<small class="text-muted">(${conversation.owner.email})</small>` : ''}
                                </div>
                            `;
            } else {
                assignmentHTML += `
                                <div class="mb-2">
                                    <strong><i class="mdi mdi-alert text-warning"></i> Owner:</strong>
                                    <span class="badge bg-secondary">Unassigned</span>
                                </div>
                            `;
            }

            if (conversation.assistants && conversation.assistants.length > 0) {
                assignmentHTML += `<div class="mb-2"><strong><i class="mdi mdi-account-multiple text-info"></i> Assistants:</strong></div>`;
                assignmentHTML += `<div class="d-flex flex-wrap gap-2">`;
                conversation.assistants.forEach(assistant => {
                    assignmentHTML += `
                                    <span class="badge bg-info">
                                        ${assistant.name}
                                        ${assistant.email ? `<small>(${assistant.email})</small>` : ''}
                                    </span>
                                `;
                });
                assignmentHTML += `</div>`;
            } else {
                assignmentHTML += `
                                <div class="mb-2">
                                    <strong><i class="mdi mdi-account-multiple text-info"></i> Assistants:</strong>
                                    <span class="text-muted">None</span>
                                </div>
                            `;
            }

            currentAssignmentsEl.innerHTML = assignmentHTML;

            // Load assignable agents
            const agents = await window.conversationChat.getAssignableAgents(conversationId);

            // Get permissions from chat object (permission-based checks)
            const chatPermissions = window.conversationChat.chatPermissions || {};
            const canAssign = chatPermissions.can_assign || chatPermissions.is_super_admin || false;
            const canTransferOwnership = chatPermissions.can_transfer_ownership || chatPermissions.is_super_admin || false;
            const isOwner = conversation.owner_id === currentUserId;

            // Populate owner selects (for users with transfer ownership permission)
            if (canTransferOwnership) {
                document.getElementById('ownerManagementSection').style.display = conversation.owner_id ? 'none' : 'block';
                document.getElementById('ownershipTransferSection').style.display = conversation.owner_id ? 'block' : 'none';

                const ownerSelect = document.getElementById('ownerSelect');
                const newOwnerSelect = document.getElementById('newOwnerSelect');

                ownerSelect.innerHTML = '<option value="">Select owner...</option>';
                newOwnerSelect.innerHTML = '<option value="">Select new owner...</option>';

                agents.forEach(agent => {
                    if (agent.id !== conversation.owner_id) {
                        ownerSelect.innerHTML += `<option value="${agent.id}">${agent.name} (${agent.email}) (${agent.role})</option>`;
                        newOwnerSelect.innerHTML += `<option value="${agent.id}">${agent.name} (${agent.email}) (${agent.role})</option>`;
                    }
                });
            } else {
                // Hide ownership sections if user doesn't have transfer permission
                document.getElementById('ownerManagementSection').style.display = 'none';
                document.getElementById('ownershipTransferSection').style.display = 'none';
            }

            // Show assistant management if user is owner or has assignment permission
            if (isOwner || canAssign) {
                document.getElementById('assistantManagementSection').style.display = 'block';

                const assistantSelect = document.getElementById('assistantSelect');
                assistantSelect.innerHTML = '<option value="">Select assistant...</option>';

                agents.forEach(agent => {
                    // Exclude owner and existing assistants
                    if (agent.id !== conversation.owner_id &&
                        !conversation.assistants.some(a => a.id === agent.id)) {
                        assistantSelect.innerHTML += `<option value="${agent.id}">${agent.name} (${agent.email}) (${agent.role})</option>`;
                    }
                });

                // Display current assistants with remove buttons
                const assistantsList = document.getElementById('assistantsList');
                if (conversation.assistants && conversation.assistants.length > 0) {
                    assistantsList.innerHTML = '<div class="assistants-container">';
                    conversation.assistants.forEach(assistant => {
                        assistantsList.innerHTML += `
                                        <div class="assistant-item">
                                            <div class="assistant-avatar">
                                                <i class="mdi mdi-account-circle"></i>
                                            </div>
                                            <div class="assistant-info">
                                                <span class="assistant-name">${assistant.name}</span>
                                                <small class="assistant-role">Assistant</small>
                                            </div>
                                            <button class="assistant-remove-btn"
                                                    onclick="removeAssistant(${conversationId}, ${assistant.id})"
                                                    title="Remove assistant">
                                                <i class="mdi mdi-close"></i>
                                            </button>
                                        </div>
                                    `;
                    });
                    assistantsList.innerHTML += '</div>';
                } else {
                    assistantsList.innerHTML = `
                                    <div class="assistants-empty-state">
                                        <i class="mdi mdi-account-group-outline"></i>
                                        <span>No assistants assigned yet</span>
                                    </div>
                                `;
                }
            }

            // Initialize/Refresh Select2 for searchable dropdowns
            $('.select2').each(function() {
                $(this).select2({
                    theme: 'bootstrap-5',
                    placeholder: $(this).find('option:first').text() || 'Select...',
                    dropdownParent: $('#assignmentManagementModal'),
                    width: '100%'
                });
            });

            // Bind event listeners with stable handlers (prevent duplicates)
            const assignBtn = document.getElementById('assignOwnerBtn');
            if (assignBtn) {
                if (assignBtn._boundAssignHandlerId !== conversationId) {
                    if (assignBtn._boundAssignHandler) {
                        assignBtn.removeEventListener('click', assignBtn._boundAssignHandler);
                    }
                    const handler = () => handleAssignOwner(conversationId);
                    assignBtn.addEventListener('click', handler);
                    assignBtn._boundAssignHandler = handler;
                    assignBtn._boundAssignHandlerId = conversationId;
                }
            }

            const transferBtn = document.getElementById('transferOwnershipBtn');
            if (transferBtn) {
                if (transferBtn._boundTransferHandlerId !== conversationId) {
                    if (transferBtn._boundTransferHandler) {
                        transferBtn.removeEventListener('click', transferBtn._boundTransferHandler);
                    }
                    const handler = () => handleTransferOwnership(conversationId);
                    transferBtn.addEventListener('click', handler);
                    transferBtn._boundTransferHandler = handler;
                    transferBtn._boundTransferHandlerId = conversationId;
                }
            }

            const addBtn = document.getElementById('addAssistantBtn');
            if (addBtn) {
                if (addBtn._boundAssistantHandlerId !== conversationId) {
                    if (addBtn._boundAssistantHandler) {
                        addBtn.removeEventListener('click', addBtn._boundAssistantHandler);
                    }
                    const handler = () => handleAddAssistant(conversationId);
                    addBtn.addEventListener('click', handler);
                    addBtn._boundAssistantHandler = handler;
                    addBtn._boundAssistantHandlerId = conversationId;
                }
            }
        }

        /**
         * NEW: Handle assign owner
         */
        async function handleAssignOwner(conversationId) {
            const userId = document.getElementById('ownerSelect').value;
            if (!userId) {
                showNotification('Please select an owner', 'warning');
                return;
            }

            const success = await window.conversationChat.assignOwner(conversationId, userId);
            if (success) {
                // Reload modal data
                const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
                await loadAssignmentModalData(conversationId, conversation);
            }
        }

        /**
         * NEW: Handle transfer ownership
         */
        async function handleTransferOwnership(conversationId) {
            const newOwnerId = document.getElementById('newOwnerSelect').value;
            if (!newOwnerId) {
                showNotification('Please select a new owner', 'warning');
                return;
            }

            const keepOldOwner = document.getElementById('keepOldOwnerAsAssistant').checked;
            const transferBtn = document.getElementById('transferOwnershipBtn');
            if (transferBtn) transferBtn.disabled = true;

            const success = await window.conversationChat.transferOwnership(conversationId, newOwnerId, keepOldOwner);

            if (transferBtn) transferBtn.disabled = false;
            if (success) {
                // Reload modal data
                const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
                await loadAssignmentModalData(conversationId, conversation);
            }
        }

        /**
         * NEW: Handle add assistant
         */
        async function handleAddAssistant(conversationId) {
            const userId = document.getElementById('assistantSelect').value;
            if (!userId) {
                showNotification('Please select an assistant', 'warning');
                return;
            }

            const btn = document.getElementById('addAssistantBtn');
            btn.disabled = true;
            const success = await window.conversationChat.addAssistant(conversationId, userId);
            btn.disabled = false;
            if (success) {
                // Reload modal data
                const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
                await loadAssignmentModalData(conversationId, conversation);
            }
        }

        /**
         * NEW: Handle remove assistant
         */
        async function removeAssistant(conversationId, userId) {
            if (!confirm('Are you sure you want to remove this assistant?')) {
                return;
            }

            const success = await window.conversationChat.removeAssistant(conversationId, userId);
            if (success) {
                // Reload modal data
                const conversation = window.conversationChat.allConversations.find(c => c.id == conversationId);
                await loadAssignmentModalData(conversationId, conversation);
            }
        }

        /**
         * Copy conversation link from modal
         */
        function copyConversationLinkFromModal() {
            // Get the active conversation ID
            const conversationId = window.conversationChat?.activeConversation;

            if (!conversationId) {
                showNotification('No conversation selected', 'error');
                return;
            }

            try {
                // Generate the shareable link
                const baseUrl = window.location.origin;
                const shareableLink = `${baseUrl}/conversations/chat?conv=${conversationId}`;

                // Copy to clipboard
                navigator.clipboard.writeText(shareableLink).then(() => {
                    showNotification('Link copied to clipboard!', 'success');
                    // Close the modal after copying
                    closeConversationInfoModal();
                }).catch(err => {
                    // Fallback: Show the link in a modal if clipboard API fails
                    Swal.fire({
                        title: 'Copy Conversation Link',
                        html: `<p>Copy this link:</p><input type="text" class="form-control" value="${shareableLink}" readonly onclick="this.select()">`,
                        icon: 'info',
                        confirmButtonText: 'Close'
                    });
                    closeConversationInfoModal();
                });
            } catch (error) {
                showNotification('Failed to copy link', 'error');
            }
        }

        // Load agents list
        async function loadAgentsList() {
            const agentsListContainer = document.getElementById('agentsList');
            agentsListContainer.innerHTML =
                '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading agents...</div>';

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
                const response = await fetch(
                    `/conversations/api/conversation/${currentConversationIdForAssignment}/assign-to-agent`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        agent_id: selectedAgentId
                    })
                });

                const data = await response.json();

                if (data.success) {
                    // Show success message
                    if (window.conversationChat) {
                        window.conversationChat.showNotification('Conversation assigned successfully!', 'success');

                        // Update conversation in allConversations array (DRY - no API call)
                        const conv = window.conversationChat.allConversations.find(c => c.id ==
                            currentConversationIdForAssignment);
                        if (conv && data.conversation) {
                            // Update the conversation with new assignment data
                            conv.assigned_agent_id = data.conversation.assigned_agent_id;
                            conv.assigned_agent_name = data.conversation.assigned_agent_name;
                            conv.assigned_agent_email = data.conversation.assigned_agent_email;

                            // UPDATED: Also update new owner and assistants fields
                            conv.owner_id = data.conversation.owner_id;
                            conv.owner = data.conversation.owner;
                            conv.assistants = data.conversation.assistants || [];
                            conv.is_user_owner = data.conversation.owner_id === window.conversationChat.currentUserId;
                            conv.is_user_assistant = (data.conversation.assistants || []).some(a => a.id === window.conversationChat.currentUserId);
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

            const infoModal = document.getElementById('conversationInfoModal');
            if (e.target === infoModal) {
                closeConversationInfoModal();
            }

            const groupInfoModal = document.getElementById('groupInfoModal');
            if (e.target === groupInfoModal) {
                closeGroupInfoModal();
            }
        });

        // Close conversation info / group info modals with ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' || e.keyCode === 27) {
                const infoModal = document.getElementById('conversationInfoModal');
                if (infoModal && infoModal.classList.contains('show')) {
                    closeConversationInfoModal();
                }
                const groupInfoModal = document.getElementById('groupInfoModal');
                if (groupInfoModal && groupInfoModal.classList.contains('show')) {
                    closeGroupInfoModal();
                }
            }
        });

        // Sync Channels and Conversations function
        function syncChannelsAndConversations(e) {
            const btn = e ? e.target : event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Syncing...';
            btn.disabled = true;

            fetch('{{ route('conversations.sync') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        alert(
                            `Sync completed!\nImported: ${data.imported}\nUpdated: ${data.updated}\nTotal: ${data.total}`);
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

            fetch('{{ route('conversations.sync') }}', {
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
            } else {
                $(".welcome-container").show();
            }

            $('.back-icon').on('click', function () {
                window.conversationChat.activeConversation = null;
                window.conversationChat.activeConversationClientId = null;
                // window.conversationChat.leaveRealtimeChannels();
                // window.conversationChat.clearChatInterface();

                if ($(window).width() < 768) {
                    // 768 se chhoti screen
                    $(".conversations-sidebar").show();
                    $(".chat-messages-area").hide();
                    $(".channel-tabs-container").show();
                } else {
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
            container.innerHTML =
                '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading tags...</div>';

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
                container.innerHTML =
                    '<div class="text-muted small">No tags available. ' +
                    (canCreateTags ? '<a href="/crm/tags/create">Create one</a>' : '') +
                    '</div>';
                return;
            }

            container.innerHTML = tags.map(tag => {
                const isCurrentTag = currentConversationTags.some(ct => ct.id === tag.id);
                const isSelected = selectedTagIds.includes(tag.id);
                const selectedClass = isSelected ? 'selected' : '';
                const currentTagClass = isCurrentTag ? 'opacity-75' : '';
                const currentTagBadge = isCurrentTag ?
                    '<span class="badge bg-success ms-2" style="font-size: 9px;">Current</span>' : '';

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
            container.innerHTML =
                '<div class="text-center text-muted small"><i class="mdi mdi-loading mdi-spin"></i> Loading...</div>';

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
                const response = await fetch(
                    `/conversations/api/conversation/${selectedConversationIdForTags}/assign-tags`, {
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
                        const conv = window.conversationChat.allConversations.find(c => c.id ==
                            selectedConversationIdForTags);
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
                const response = await fetch(
                    `/conversations/api/conversation/${selectedConversationIdForTags}/tag/${tagId}`, {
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
                        const conv = window.conversationChat.allConversations.find(c => c.id ==
                            selectedConversationIdForTags);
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

        async function openAssignLabelsModal(conversationId) {
            selectedConversationIdForLabels = conversationId;
            selectedLabelIds = [];
            currentConversationLabels = []; // Reset previous conversation state

            const modal = document.getElementById('assignLabelsModal');
            modal.classList.add('show');

            // Show loading state for available labels
            document.getElementById('labelsListContainer').innerHTML = 
                '<div class="text-center"><i class="mdi mdi-loading mdi-spin"></i> Loading labels...</div>';

            // Load current labels first to avoid race condition with displaying available labels
            await loadCurrentLabels(conversationId);
            
            // Then load available labels, so they reflect the correct current labels
            await loadAvailableLabels();
        }

        async function toggleFavoriteConversation(conversationId, isFavorite) {
            try {
                const response = await fetch(
                    `/conversations/api/conversation/${conversationId}/toggle-favorite`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                const data = await response.json();

                if (data.success) {
                    showNotification(data.message, 'success');
                    // Reload conversations to update the list and show favorite status
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification(data.error || 'Failed to toggle favorite status', 'error');
                }
            } catch (error) {
                console.error('Error toggling favorite:', error);
                showNotification('Failed to toggle favorite status', 'error');
            }
        }

        async function togglePinConversation(conversationId, isPinned) {
            try {
                const response = await fetch(
                    `/conversations/api/conversation/${conversationId}/toggle-pin`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                const data = await response.json();

                if (data.success) {
                    showNotification(data.message, 'success');
                    // Reload conversations to update the list and show pinned at top
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification(data.error || 'Failed to toggle pin status', 'error');
                }
            } catch (error) {
                console.error('Error toggling pin:', error);
                showNotification('Failed to toggle pin status', 'error');
            }
        }

        async function archiveConversation(conversationId) {
            // show confirmation modal
            let result = await Swal.fire({
                title: 'Archive Conversation',
                text: 'Are you sure you want to archive this conversation?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, archive it!',
            });

            if (result.isConfirmed) {
                try {
                    let response = await fetch(
                        `/conversations/api/conversation/${conversationId}/archive`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    });
                    let data = await response.json();
                    if (data.success) {
                        showNotification('Conversation archived successfully', 'success');
                        // Reload conversations to update the list
                        if (window.conversationChat) {
                            window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                        }
                    } else {
                        showNotification('Failed to archive conversation', 'error');
                    }
                } catch (error) {
                    console.error('Error archiving conversation:', error);
                    showNotification('Error archiving conversation', 'error');
                }
            }
        }

        async function unarchiveConversation(conversationId) {
            // show confirmation modal
            let result = await Swal.fire({
                title: 'Unarchive Conversation',
                text: 'Are you sure you want to unarchive this conversation?',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'Yes, unarchive it!',
            });

            if (result.isConfirmed) {
                try {
                    let response = await fetch(
                        `/conversations/api/conversation/${conversationId}/unarchive`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    });
                    let data = await response.json();
                    if (data.success) {
                        showNotification('Conversation unarchived successfully', 'success');
                        // Reload conversations to update the list
                        if (window.conversationChat) {
                            window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                        }
                    } else {
                        showNotification('Failed to unarchive conversation', 'error');
                    }
                } catch (error) {
                    console.error('Error unarchiving conversation:', error);
                    showNotification('Error unarchiving conversation', 'error');
                }
            }
        }

        /**
         * Share conversation link - generates a shareable link and copies to clipboard
         */
        function shareConversationLink(conversationId) {
            try {
                // Generate the shareable link with conversation ID
                const baseUrl = window.location.origin;
                const shareableLink = `${baseUrl}/conversations/chat?conv=${conversationId}`;

                // Copy to clipboard
                navigator.clipboard.writeText(shareableLink).then(() => {
                    showNotification('Link copied to clipboard!', 'success');
                }).catch(err => {
                    // Fallback: Show the link in a modal if clipboard API fails
                    Swal.fire({
                        title: 'Share Conversation Link',
                        html: `<p>Copy this link to share:</p><input type="text" class="form-control" value="${shareableLink}" readonly onclick="this.select()">`,
                        icon: 'info',
                        confirmButtonText: 'Close'
                    });
                });
            } catch (error) {
                showNotification('Failed to generate share link', 'error');
            }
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

                if (data.success && data.available_labels) {
                    allAvailableLabels = data.available_labels;
                    displayAvailableLabels(data.available_labels);
                } else {
                    container.innerHTML = '<div class="text-danger small">Invalid response from server</div>';
                }
            } catch (error) {
                container.innerHTML =
                    '<div class="text-danger small">Error loading labels. Check console for details.</div>';
            }
        }

        // Display available labels
        function displayAvailableLabels(labels) {
            const container = document.getElementById('labelsListContainer');

            if (labels.length === 0) {
                container.innerHTML =
                    '<div class="text-muted small">No labels available. ' +
                    (canCreateLabels ? '<a href="/crm/labels/create">Create one</a>' : '') +
                    '</div>';
                return;
            }

            container.innerHTML = labels.map(label => {
                const isCurrentLabel = currentConversationLabels.some(cl => cl.id === label.id);
                const isSelected = selectedLabelIds.includes(label.id);
                const selectedClass = isSelected ? 'selected' : '';
                const currentLabelClass = isCurrentLabel ? 'opacity-75' : '';
                const currentLabelBadge = isCurrentLabel ?
                    '<span class="badge bg-success ms-1" style="font-size: 9px;">Current</span>' : '';
                const typeIcon = label.is_global ? '<i class="mdi mdi-earth" title="Global"></i>' :
                    '<i class="mdi mdi-account" title="Individual"></i>';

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
            container.innerHTML =
                '<div class="text-center text-muted small"><i class="mdi mdi-loading mdi-spin"></i> Loading...</div>';

            try {
                const response = await fetch(`/conversations/api/conversation/${conversationId}/labels`);
                const data = await response.json();

                if (data.success) {
                    currentConversationLabels = data.labels;
                    displayCurrentLabels(data.labels);
                } else {
                    currentConversationLabels = [];
                    container.innerHTML = '<div class="text-muted small">No labels assigned</div>';
                }
            } catch (error) {
                console.error('Error loading current labels:', error);
                currentConversationLabels = [];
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
                    if (window.conversationChat) {
                        const channelId = window.conversationChat.selectedChannelId ?? window.conversationChat
                            .currentChannel;

                        if (channelId !== null && channelId !== undefined) {
                            try {
                                // Fetch just this conversation's updated data
                                const url = `/conversations/api/conversation/${selectedConversationIdForLabels}/labels`;
                                const response = await fetch(url);
                                const data = await response.json();

                                if (data.success && data.labels) {
                                    // Update in allConversations
                                    const convIndex = window.conversationChat.allConversations.findIndex(c => c.id ==
                                        selectedConversationIdForLabels);
                                    if (convIndex !== -1) {
                                        window.conversationChat.allConversations[convIndex].labels = data.labels;
                                    }

                                    // Update in filtered conversations
                                    const filteredIndex = window.conversationChat.conversations.findIndex(c => c.id ==
                                        selectedConversationIdForLabels);
                                    if (filteredIndex !== -1) {
                                        window.conversationChat.conversations[filteredIndex].labels = data.labels;
                                    }

                                    // Re-render the conversation list
                                    window.conversationChat.renderConversations();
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
                                await window.conversationChat.loadConversations(channelId);
                            }
                        } else {
                            console.warn('⚠️ No channel ID available!');
                        }
                    } else {
                        console.warn('⚠️ conversationChat not found!');
                    }
                } else {
                    showNotification('Label is already assigned ', 'error');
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
                        const channelId = window.conversationChat.selectedChannelId ?? window.conversationChat
                            .currentChannel;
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
        const MAX_ATTACHMENTS = 100;
        const ALLOWED_MIME_TYPES = []; // No longer restricted, any type allowed
        const MAX_FILE_SIZE = 100 * 1024 * 1024; // 50MB per file (maximum allowed)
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
            const {
                dataUrl,
                name,
                type,
                lastModified
            } = serialized;
            const parts = dataUrl.split(',');
            if (parts.length < 2) {
                return new File([], name || 'attachment', {
                    type: type || 'application/octet-stream'
                });
            }

            const mime = type || parts[0].match(/:(.*?);/)[1] || 'application/octet-stream';
            const binary = atob(parts[1]);
            const len = binary.length;
            const buffer = new Uint8Array(len);

            for (let i = 0; i < len; i++) {
                buffer[i] = binary.charCodeAt(i);
            }

            return new File([buffer], name || 'attachment', {
                type: mime,
                lastModified: lastModified || Date.now()
            });
        }
        let activeFormats = new Set(); // Track active formatting
        let liveFormattingMode = null; // Current active live formatting mode (bold, italic, underline, or null)
        let formatStartPosition = null; // Position where formatting started
        let quillEditor = null; // Quill rich text editor instance

        function addFilesWithValidation(files, options = {}) {
            const { imagesOnly = false, scrollPreview = false } = options;
            const fileList = Array.from(files || []).filter(Boolean);
            if (fileList.length === 0) return;

            const validFiles = [];
            const errors = [];

            for (const file of fileList) {
                // Deduplicate: don't add the same file twice
                const isDuplicate = selectedFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified) ||
                                   validFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);

                if (isDuplicate) {
                    console.log('📎 Skipping duplicate file:', file.name);
                    continue;
                }

                if (selectedFiles.length + validFiles.length >= MAX_ATTACHMENTS) {
                    errors.push(`Maximum ${MAX_ATTACHMENTS} attachments allowed`);
                    break;
                }

                if (imagesOnly && !file.type.startsWith('image/')) {
                    errors.push(`${file.name}: Only images can be added via drag & drop`);
                    continue;
                }

                if (file.size > MAX_FILE_SIZE) {
                    const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
                    errors.push(`${file.name}: File size (${fileSizeMB} MB) exceeds maximum limit of 50 MB`);
                    continue;
                }


                validFiles.push(file);
            }

            if (errors.length > 0) {
                alert('Some files were not added:\n\n' + errors.join('\n'));
            }

            if (validFiles.length > 0) {
                selectedFiles.push(...validFiles);
                showAllFilePreviews();
                persistAttachmentDraftIfAllowed();
                if (scrollPreview) {
                    const previewArea = document.getElementById('attachmentPreviewArea');
                    if (previewArea) {
                        previewArea.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            }
        }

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

            addFilesWithValidation(files);

            // Reset file input
            event.target.value = '';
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
            previewGrid.className = 'preview-grid';

            selectedFiles.forEach((file, index) => {
                const previewCard = createFilePreviewCard(file, index);
                previewGrid.appendChild(previewCard);
            });

            previewArea.appendChild(previewGrid);
            previewArea.style.display = 'block';
        }

        // Create a preview card for a single file
        function createFilePreviewCard(file, index) {
            const card = document.createElement('div');
            card.className = 'file-preview-card';

            // Thumbnail container
            const thumbnail = document.createElement('div');
            thumbnail.className = 'file-preview-thumbnail';

            // Show preview based on file type
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    thumbnail.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    thumbnail.onclick = () => {
                        if (window.openImagePreview) {
                            window.openImagePreview(e.target.result, file.name);
                        }
                    };
                };
                reader.readAsDataURL(file);
            } else {
                // File icon
                const icon = getFileIcon(file.type, file.name);
                thumbnail.innerHTML = `
                        <div class="text-center">
                            <i class="mdi mdi-${icon}" style="font-size: 32px; color: #6c757d;"></i>
                        </div>
                    `;
            }

            // File info
            const info = document.createElement('div');
            info.className = 'file-preview-info';
            info.innerHTML = `
                    <div class="file-preview-filename" title="${file.name}">
                        ${file.name}
                    </div>
                    <div class="file-preview-filesize">
                        ${formatFileSize(file.size)}
                    </div>
                `;

            // Remove button
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn-remove-preview';
            removeBtn.innerHTML = '<i class="mdi mdi-close"></i>';
            removeBtn.title = 'Remove attachment';
            removeBtn.onclick = (e) => {
                e.stopPropagation();
                removeAttachment(index);
            };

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
            } else {
                // Remove all files
                selectedFiles = [];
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
            if (mimeType.includes('zip') || mimeType.includes('rar') || mimeType.includes('compressed'))
                return 'folder-zip-outline';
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
        const MAX_CHARACTER_LIMIT = 15000;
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
                                    key: 'Enter',
                                    handler: function (range, context) {
                                        // If mention dropdown is active, let its handler deal with Enter
                                        if (window.conversationChat?.mentionState?.active) {
                                            const { filteredList, selectedIndex } = window.conversationChat.mentionState;
                                            if (filteredList.length > 0) {
                                                const selected = filteredList[selectedIndex];
                                                if (selected) {
                                                    window.conversationChat.insertMention(selected.phone, selected.name);
                                                }
                                                return false; // Prevent Quill from inserting a newline
                                            }
                                        }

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

                // ✅ COPY-PASTE IMAGE SUPPORT - Handle paste events for images before Quill inserts them
                const quillRoot = quillEditor?.root;
                if (quillRoot) {
                    quillRoot.addEventListener('paste', function(e) {
                        const clipboardItems = e.clipboardData?.items;
                        if (!clipboardItems) return;

                        const pastedImages = [];
                        for (let i = 0; i < clipboardItems.length; i++) {
                            const item = clipboardItems[i];
                            if (item.type && item.type.startsWith('image/')) {
                                const file = item.getAsFile();
                                if (file) pastedImages.push(file);
                            }
                        }

                        if (pastedImages.length === 0) {
                            return;
                        }

                        // Prevent Quill (and the browser) from inserting the image into the editor
                        e.preventDefault();
                        e.stopImmediatePropagation();

                        console.log('📋 Image pasted from clipboard', {
                            count: pastedImages.length,
                            files: pastedImages.map(f => ({ name: f.name, type: f.type, size: f.size }))
                        });
                        addFilesWithValidation(pastedImages, {
                            imagesOnly: true,
                            scrollPreview: true
                        });
                    }, true);

                    // ✅ DRAG & DROP IMAGE SUPPORT - Prevent Quill from inserting dropped images
                    quillRoot.addEventListener('drop', function (e) {
                        const types = e?.dataTransfer?.types;
                        if (!types || !Array.from(types).includes('Files')) return;

                        // IMPORTANT: Stop propagation to prevent messageInputArea's drop listener from firing too
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();

                        addFilesWithValidation(e.dataTransfer?.files, {
                            imagesOnly: true,
                            scrollPreview: true
                        });
                    }, true);
                }

                const messageInputArea = document.getElementById('messageInputArea');
                if (messageInputArea) {
                    let dragDepth = 0;

                    const hasFileTransfer = (evt) => {
                        const types = evt?.dataTransfer?.types;
                        return types && Array.from(types).includes('Files');
                    };

                    const hasImageTransfer = (evt) => {
                        if (!hasFileTransfer(evt)) return false;
                        const items = evt?.dataTransfer?.items;
                        if (!items || items.length === 0) return true; // Fallback: assume file drag
                        return Array.from(items).some(item => item.kind === 'file' && item.type.startsWith('image/'));
                    };

                    messageInputArea.addEventListener('dragenter', function (e) {
                        if (!hasImageTransfer(e)) return;
                        e.preventDefault();
                        dragDepth += 1;
                        messageInputArea.classList.add('drag-over');
                    });

                    messageInputArea.addEventListener('dragover', function (e) {
                        if (!hasImageTransfer(e)) return;
                        e.preventDefault();
                        e.dataTransfer.dropEffect = 'copy';
                    });

                    messageInputArea.addEventListener('dragleave', function (e) {
                        dragDepth = Math.max(0, dragDepth - 1);
                        if (dragDepth === 0) {
                            messageInputArea.classList.remove('drag-over');
                        }
                    });

                    messageInputArea.addEventListener('drop', function (e) {
                        if (!hasImageTransfer(e)) {
                            dragDepth = 0;
                            messageInputArea.classList.remove('drag-over');
                            return;
                        }
                        e.preventDefault();
                        dragDepth = 0;
                        messageInputArea.classList.remove('drag-over');
                        const droppedFiles = e.dataTransfer?.files;
                        addFilesWithValidation(droppedFiles, {
                            imagesOnly: true,
                            scrollPreview: true
                        });
                    });

                    document.addEventListener('dragend', function () {
                        dragDepth = 0;
                        messageInputArea.classList.remove('drag-over');
                    });

                    document.addEventListener('drop', function () {
                        dragDepth = 0;
                        messageInputArea.classList.remove('drag-over');
                    });
                }

                // Listen to text changes for draft saving, typing indicator, and character limit
                quillEditor.on('text-change', function (delta, oldDelta, source) {
                    // Update character counter
                    updateCharacterCounter();

                    // ✅ SYNC: Update format buttons when text changes (e.g. manual clear)
                    const selection = quillEditor.getSelection();
                    const formats = quillEditor.getFormat(selection);
                    updateFormatButtons(formats);

                    if (source === 'user') {
                        // ✅ FIX: Get text WITHOUT trimming to count all characters including whitespace
                        // Quill adds a trailing newline, so we subtract 1 from the length
                        const fullText = quillEditor.getText();
                        const plainTextCount = fullText.length > 0 ? fullText.length - 1 : 0; // Subtract Quill's trailing newline

                        // ✅ PERSISTENCE FIX: If editor is empty, ensure active formats persist
                        if (plainTextCount === 0) {
                            const boldBtn = document.querySelector('.format-btn[data-format="bold"]');
                            const italicBtn = document.querySelector('.format-btn[data-format="italic"]');
                            
                            if (boldBtn && boldBtn.classList.contains('active')) {
                                quillEditor.format('bold', true);
                            }
                            if (italicBtn && italicBtn.classList.contains('active')) {
                                quillEditor.format('italic', true);
                            }
                        }

                        // ✅ NEW: Also check formatted HTML length
                        const htmlContent = getQuillHTML();
                        const formattedCount = htmlContent ? htmlContent.length : plainTextCount;

                        // Use the larger count for validation
                        const charCount = Math.max(plainTextCount, formattedCount);

                        // If over limit, truncate and show notification
                        if (charCount > MAX_CHARACTER_LIMIT) {
                            // Prevent further input by removing the excess text
                            const excess = plainTextCount - MAX_CHARACTER_LIMIT;
                            if (excess > 0) {
                                quillEditor.deleteText(MAX_CHARACTER_LIMIT, excess);
                            }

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
                            // window.conversationChat.handleTyping(true);

                            // Save draft (or clear it if text is empty)
                            if (window.conversationChat.activeConversation) {
                                window.conversationChat.handleDraftSave();
                            }

                            // Check for @mention trigger (group chat participant dropdown)
                            window.conversationChat.checkMentionTrigger();
                        }
                    }
                });

                // Listen to selection change (blur event and format sync)
                quillEditor.on('selection-change', function (range, oldRange, source) {
                    if (!range && window.conversationChat) {
                        // Lost focus
                        // window.conversationChat.handleTyping(false);
                    }

                    if (range) {
                        // Update format buttons based on current selection
                        const formats = quillEditor.getFormat(range);
                        updateFormatButtons(formats);
                    }
                });
            }
        }

        // Update character counter display
        function updateCharacterCounter() {
            if (!quillEditor) return;

            // ✅ FIX: Count all characters including whitespace (except Quill's trailing newline)
            const fullText = quillEditor.getText();
            const plainTextCount = fullText.length > 0 ? fullText.length - 1 : 0; // Subtract Quill's trailing newline

            // ✅ FIX: If text is empty (only whitespace), show 0 instead of counting HTML tags
            const trimmedText = fullText.trim();
            if (!trimmedText || trimmedText.length === 0) {
                // No actual content, show 0
                const counterElement = document.getElementById('characterCounter');
                const charCountElement = document.getElementById('charCount');

                if (charCountElement) {
                    charCountElement.textContent = 0;
                    charCountElement.title = '';
                }

                if (counterElement) {
                    counterElement.classList.remove('warning', 'danger');
                }
                return;
            }

            // ✅ NEW: Only check formatted HTML length if there's actual content
            const htmlContent = getQuillHTML();
            const formattedCount = htmlContent ? htmlContent.length : plainTextCount;

            // Use the larger count for display and validation (only when there's actual content)
            const charCount = Math.max(plainTextCount, formattedCount);

            const counterElement = document.getElementById('characterCounter');
            const charCountElement = document.getElementById('charCount');

            if (charCountElement) {
                charCountElement.textContent = charCount;

                // Show indicator if formatted content is longer than plain text
                if (formattedCount > plainTextCount && formattedCount > plainTextCount * 1.1) {
                    charCountElement.title = `Plain text: ${plainTextCount}, With formatting: ${formattedCount}`;
                } else {
                    charCountElement.title = '';
                }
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
        // Update format buttons based on current formats
        function updateFormatButtons(formats) {
            const boldBtn = document.querySelector('.format-btn[data-format="bold"]');
            const italicBtn = document.querySelector('.format-btn[data-format="italic"]');

            if (boldBtn) boldBtn.classList.toggle('active', !!formats.bold);
            if (italicBtn) italicBtn.classList.toggle('active', !!formats.italic);
        }

        // Apply text formatting using Quill API
        function applyTextFormatting(format) {
            if (!quillEditor) return;

            const selection = quillEditor.getSelection();
            const currentFormat = quillEditor.getFormat(selection);
            const isActive = !!currentFormat[format];

            if (selection && selection.length > 0) {
                // Apply/remove formatting to selected text
                quillEditor.formatText(selection.index, selection.length, format, !isActive);
                showTemporaryToast(`${capitalize(format)} ${isActive ? 'removed' : 'applied'}`, 'success');
            } else {
                // Toggle format for next typed text
                quillEditor.format(format, !isActive);
                showTemporaryToast(`${capitalize(format)} mode ${!isActive ? 'on' : 'off'}`, 'info');
            }

            // Sync buttons immediately
            const newFormats = quillEditor.getFormat(selection);
            updateFormatButtons(newFormats);

            // Focus back to editor
            quillEditor.focus();
        }

        // Deactivate live formatting mode (for Quill)
        function deactivateLiveFormatting() {
            if (!quillEditor) return;

            // Clear all active formats
            quillEditor.format('bold', false);
            quillEditor.format('italic', false);

            // Sync buttons
            updateFormatButtons({});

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
            let text = quillEditor.getText().trim();
            // Convert @Name mentions back to @phone for sending
            text = convertMentionNamesToPhones(text);
            return text;
        }

        // Get HTML from Quill
        function getQuillHTML() {
            let html = quillEditor.root.innerHTML.trim();
            // Clean up trailing empty paragraphs
            html = html.replace(/(<p><br><\/p>)+$/, '').trim();
            // Convert @Name mentions back to @phone for sending
            html = convertMentionNamesToPhones(html);
            return html;
        }

        /**
         * Convert @DisplayName mentions back to @phone using the tracked insertions map.
         * This ensures the backend/WhatsApp receives @phone format while the editor shows @Name.
         */
        function convertMentionNamesToPhones(text) {
            const chat = window.conversationChat;
            if (!chat || !chat.mentionInsertions) return text;
            const insertions = chat.mentionInsertions;
            // Sort by name length descending to avoid partial replacements
            const names = Object.keys(insertions).sort((a, b) => b.length - a.length);
            for (const name of names) {
                const phone = insertions[name];
                if (name !== phone) {
                    // Replace @Name with @phone (escape regex special chars in name)
                    const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                    text = text.replace(new RegExp('@' + escaped, 'g'), '@' + phone);
                }
            }
            return text;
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
            // Add a boundary space before/after the marker when adjacent text is not already spaced,
            // because WhatsApp only recognises *bold* when the asterisk is preceded/followed by
            // whitespace (or is at the start/end of the message).
            temp.querySelectorAll('strong, b').forEach(el => {
                const trimmed = el.textContent.trim();
                if (trimmed) {
                    const prevText = el.previousSibling ? (el.previousSibling.textContent || '') : '';
                    const nextText = el.nextSibling ? (el.nextSibling.textContent || '') : '';
                    const spaceBefore = prevText && !/[\s\n]$/.test(prevText) ? ' ' : '';
                    const spaceAfter = nextText && !/^[\s\n]/.test(nextText) ? ' ' : '';
                    const textNode = document.createTextNode(`${spaceBefore}*${trimmed}*${spaceAfter}`);
                    el.parentNode.replaceChild(textNode, el);
                }
            });

            // Italic: _text_ - trim all spaces from inside markers
            temp.querySelectorAll('em, i').forEach(el => {
                const trimmed = el.textContent.trim();
                if (trimmed) {
                    const prevText = el.previousSibling ? (el.previousSibling.textContent || '') : '';
                    const nextText = el.nextSibling ? (el.nextSibling.textContent || '') : '';
                    const spaceBefore = prevText && !/[\s\n]$/.test(prevText) ? ' ' : '';
                    const spaceAfter = nextText && !/^[\s\n]/.test(nextText) ? ' ' : '';
                    const textNode = document.createTextNode(`${spaceBefore}_${trimmed}_${spaceAfter}`);
                    el.parentNode.replaceChild(textNode, el);
                }
            });

            // Preserve newlines: Replace <br> with newline
            temp.querySelectorAll('br').forEach(br => {
                br.replaceWith(document.createTextNode('\n'));
            });

            // Handle paragraph breaks (Quill uses <p> for each line)
            const paragraphs = Array.from(temp.querySelectorAll('p'));
            paragraphs.forEach((p, index) => {
                // Add newline between paragraphs, but not after the last one
                if (index < paragraphs.length - 1) {
                    p.after(document.createTextNode('\n'));
                }
            });

            // Get text content and remove excessive consecutive newlines
            return temp.textContent.replace(/\n{3,}/g, '\n\n').trim();
        }

        /**
         * Telegram: Bold **text**, Italic _text_
         * Note: Telegram uses double asterisk for bold and single underscore for italic
         */
        function toTelegram(html) {
            if (!html) return '';

            const temp = document.createElement('div');
            temp.innerHTML = html.trim();

            // Bold: **text** - add boundary spaces when adjacent text is not already spaced
            temp.querySelectorAll('strong, b').forEach(el => {
                const trimmed = el.textContent.trim();
                if (trimmed) {
                    const prevText = el.previousSibling ? (el.previousSibling.textContent || '') : '';
                    const nextText = el.nextSibling ? (el.nextSibling.textContent || '') : '';
                    const spaceBefore = prevText && !/[\s\n]$/.test(prevText) ? ' ' : '';
                    const spaceAfter = nextText && !/^[\s\n]/.test(nextText) ? ' ' : '';
                    const textNode = document.createTextNode(`${spaceBefore}**${trimmed}**${spaceAfter}`);
                    el.parentNode.replaceChild(textNode, el);
                }
            });

            // Italic: _text_ - add boundary spaces when adjacent text is not already spaced
            temp.querySelectorAll('em, i').forEach(el => {
                const trimmed = el.textContent.trim();
                if (trimmed) {
                    const prevText = el.previousSibling ? (el.previousSibling.textContent || '') : '';
                    const nextText = el.nextSibling ? (el.nextSibling.textContent || '') : '';
                    const spaceBefore = prevText && !/[\s\n]$/.test(prevText) ? ' ' : '';
                    const spaceAfter = nextText && !/^[\s\n]/.test(nextText) ? ' ' : '';
                    const textNode = document.createTextNode(`${spaceBefore}_${trimmed}_${spaceAfter}`);
                    el.parentNode.replaceChild(textNode, el);
                }
            });

            // Preserve newlines: Replace <br> with newline
            temp.querySelectorAll('br').forEach(br => {
                br.replaceWith(document.createTextNode('\n'));
            });

            // Handle paragraph breaks (Quill uses <p> for each line)
            const paragraphs = Array.from(temp.querySelectorAll('p'));
            paragraphs.forEach((p, index) => {
                // Add newline between paragraphs, but not after the last one
                if (index < paragraphs.length - 1) {
                    p.after(document.createTextNode('\n'));
                }
            });

            // Get text content and remove excessive consecutive newlines
            return temp.textContent.replace(/\n{3,}/g, '\n\n').trim();
        }

        /**
         * Plain text - remove all formatting
         */
        function toPlainText(html) {
            if (!html) return '';
            const temp = document.createElement('div');
            temp.innerHTML = html.trim();

            // Preserve newlines: Replace <br> with newline
            temp.querySelectorAll('br').forEach(br => {
                br.replaceWith(document.createTextNode('\n'));
            });

            // Handle paragraph breaks (Quill uses <p> for each line)
            const paragraphs = Array.from(temp.querySelectorAll('p'));
            paragraphs.forEach((p, index) => {
                // Add newline between paragraphs, but not after the last one
                if (index < paragraphs.length - 1) {
                    p.after(document.createTextNode('\n'));
                }
            });

            // Get text content and remove excessive consecutive newlines
            return temp.textContent.replace(/\n{3,}/g, '\n\n').trim();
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

            // Normalize channel type (remove Channel:: prefix if present, lowercase)
            const channel = String(channelType || '')
                .replace(/^channel::/i, '') // Remove "Channel::" prefix
                .toLowerCase()
                .trim();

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
            
            // Explicitly clear formatting before clearing text to ensure state is reset
            quillEditor.format('bold', false);
            quillEditor.format('italic', false);
            
            quillEditor.setText('');
            updateCharacterCounter(); // Reset character counter to 0

            // Reset formatting buttons
            updateFormatButtons({});

            // Clear mention insertions map for the new message
            if (window.conversationChat) {
                window.conversationChat.mentionInsertions = {};
            }
        }

        // Test function for debugging WhatsApp conversion

        // Show emoji picker (simple version)
        function showEmojiPicker() {
            const input = document.getElementById('messageInput');
            const emojis = ['😀', '😃', '😄', '😁', '😆', '😅', '🤣', '😂', '🙂', '🙃', '😉', '😊', '😇',
                '🥰', '😍', '🤩', '😘', '😗', '☺️', '😚', '😙', '🥲', '😋', '😛', '😜', '🤪',
                '😝', '🤑', '🤗', '🤭', '🤫', '🤔', '🤐', '🤨', '😐', '😑', '😶', '😏', '😒',
                '🙄', '😬', '😮', '😲', '😵', '😳', '🥺', '😢', '😭', '😤', '😠', '😡', '🤬',
                '👍', '👎', '👏', '🙏', '💪', '🎉', '🎊', '❤️', '💕', '💯', '🔥', '✨', '⭐'
            ];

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
            if (!quillEditor) return;

            const range = quillEditor.getSelection(true);
            if (range) {
                quillEditor.insertText(range.index, emoji, 'user');
                quillEditor.setSelection(range.index + emoji.length, 0, 'user');
            } else {
                // If no selection/focus, append to end
                const length = quillEditor.getLength();
                quillEditor.insertText(length - 1, emoji, 'user');
                quillEditor.setSelection(length - 1 + emoji.length, 0, 'user');
            }

            quillEditor.focus();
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

        // Note: decodeHtmlEntities, parseFormattedText, normalizeSignatureHtml, and sanitizeHtml
        // have been moved to public/js/formatting.js for global availability.

        // Initialize Quill and keyboard shortcuts
        document.addEventListener('DOMContentLoaded', function () {
            // Fix mobile dropdown menu to always open upward
            const mobileMenuDropdown = document.querySelector('.mobile-only-menu .btn-icon');
            if (mobileMenuDropdown) {
                mobileMenuDropdown.addEventListener('click', function (e) {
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

            // Initialize @mention dropdown for group chats (after Quill is ready)
            if (window.conversationChat) {
                window.conversationChat.initMentionDropdown();
            }

            // Add custom keyboard shortcuts
            if (quillEditor) {
                const editorElement = quillEditor.root;

                editorElement.addEventListener('keydown', function (e) {
                    // Handle Enter key to send message (Shift+Enter for new line)
                    if (e.key === 'Enter' && !e.shiftKey) {
                        // Skip if mention dropdown is active — let it handle Enter
                        if (window.conversationChat?.mentionState?.active) return;
                        
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        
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

                    // Handle Ctrl/Cmd + B/I for formatting shortcuts - Let Quill handle them natively
                    // but we can still prevent default if we want to ensure no other browser behavior
                    if (e.ctrlKey || e.metaKey) {
                        if (e.key === 'b' || e.key === 'B' || e.key === 'i' || e.key === 'I') {
                            // We let Quill handle the formatting, but we might need to
                            // trigger a button state update manually if Quill doesn't
                            // fire selection-change immediately
                            setTimeout(() => {
                                const range = quillEditor.getSelection();
                                if (range) {
                                    const formats = quillEditor.getFormat(range);
                                    updateFormatButtons(formats);
                                }
                            }, 10);
                        }
                    }
                });
            }

            // Add click handlers to format buttons
            document.querySelectorAll('.format-btn').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const format = this.getAttribute('data-format');
                    applyTextFormatting(format);
                });
            });

            // Close formatting toolbar when clicking outside
            document.addEventListener('click', function (e) {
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

        // Global function to handle image loading errors
        window.handleImageError = function (imgElement, filename, downloadUrl) {
            // Replace the entire attachment item with a file-style fallback
            const attachmentItem = imgElement.closest('.attachment-item');
            if (attachmentItem) {
                attachmentItem.innerHTML = `
                        <div class="attachment-link" style="cursor: pointer;" onclick="downloadImage('${downloadUrl}', '${filename}')">
                            <div class="attachment-icon-wrapper">
                                <i class="mdi mdi-image-broken attachment-icon"></i>
                            </div>
                            <div class="attachment-info">
                                <span class="attachment-name" title="${filename}">${filename}</span>
                                <span class="attachment-size">Click to download</span>
                            </div>
                            <i class="mdi mdi-download attachment-download-icon"></i>
                        </div>
                    `;
                attachmentItem.classList.remove('attachment-image');
                attachmentItem.classList.add('attachment-file');
            }
        };

        // Global function to show error details
        window.showErrorDetails = function (errorDetails) {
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
                const extError = typeof errorDetails.external_error === 'string' ?
                    errorDetails.external_error :
                    JSON.stringify(errorDetails.external_error, null, 2);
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
            errorHtml +=
                '<p><small>Check your <a href="https://business.facebook.com/" target="_blank">WhatsApp Business Manager</a> for more details.</small></p>';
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

            if (!channelId) {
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
                const response = await fetch(`/conversations/api/conversation/${conversationId}/send-template`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const data = await response.json();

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

            if (!notification || !statusText || !sendTemplateBtn) {
                console.error('❌ Notification elements not found in DOM');
                return;
            }

            // ✅ FIX: Always hide notification first to prevent showing stale data
            notification.style.display = 'none';

            if (!conversation) {
                console.log('⚠️ No conversation provided, notification hidden');
                return;
            }

            // Only apply the 24h window to classic Chatwoot WhatsApp channels.
            // EXCLUDE: Periskope channels, Evolution API direct channels, and other non-Chatwoot integrations
            const channelType = (conversation.channel_type || conversation.channel?.type || '').toLowerCase();
            const configuration = conversation.channel?.configuration || conversation.configuration || {};
            const integrationSource = (conversation.integration_source || '').toLowerCase();


            // Check if this is a Periskope channel
            const isPeriskope =
                integrationSource === 'periskope' ||
                channelType.includes('peri') ||
                configuration.integration === 'periskope' ||
                configuration.periskope_identifier ||
                configuration.periskope_account_id;


            if (isPeriskope) {
                console.log('⚠️ 24h window not applicable for Periskope channel, notification hidden');
                return;
            }


            const instanceFlags = [
                configuration.instance_id,
                configuration.instance_name,
                conversation.channel?.instance_name,
            ];
            const isEvolutionDirect =
                channelType === 'whatsapp_direct' ||
                channelType.includes('direct') ||
                instanceFlags.some(Boolean);
            const isClassicWhatsApp = (channelType === 'whatsapp' || channelType.includes('whatsapp')) && !isEvolutionDirect;

            if (!isClassicWhatsApp) {
                console.log('⚠️ 24h window not applicable for this channel type, notification hidden');
                return;
            }

            // Check WhatsApp 24-hour window based on LAST INCOMING MESSAGE from customer
            // This is the correct way per WhatsApp Business API rules
            const lastIncomingMessageTime = conversation.last_incoming_message_at;
            const lastIncomingMessageAt = lastIncomingMessageTime ? new Date(lastIncomingMessageTime) : null;
            const now = new Date();
            const hoursSinceLastCustomerMessage = lastIncomingMessageAt ? (now - lastIncomingMessageAt) / (1000 * 60 * 60) :
                999;

            // Only show notification if 24-hour window is expired (based on last customer message)
            const messageInputArea = document.getElementById('messageInputArea');
            if (hoursSinceLastCustomerMessage >= 24) {
                // Outside 24-hour window - show notification and hide message input
                notification.style.display = 'flex';
                notification.className = 'whatsapp-window-notification expired';
                const hoursExpired = Math.floor(hoursSinceLastCustomerMessage - 24);
                statusText.innerHTML =
                    `<strong>24-Hour Window Expired:</strong> You can only send approved WhatsApp templates until the customer replies.`;
                sendTemplateBtn.style.display = 'inline-block';

                // Hide message input area when window expired
                if (messageInputArea) {
                    messageInputArea.style.display = 'none';
                }

            } else {
                // Within 24-hour window - notification already hidden above
                const hoursRemaining = Math.ceil(24 - hoursSinceLastCustomerMessage);

                // Show message input area when window is valid
                // BUT ONLY if user has discuss permission AND org is still in the group
                if (messageInputArea) {
                    const readOnlyIndicator = document.getElementById('readOnlyIndicator');
                    const groupLeftIndicator = document.getElementById('groupLeftIndicator');
                    const isReadOnly = readOnlyIndicator && readOnlyIndicator.style.display !== 'none';
                    const isGroupLeft = groupLeftIndicator && groupLeftIndicator.style.display !== 'none';

                    // Only show message input if user has permission and org is still a member
                    if (!isReadOnly && !isGroupLeft) {
                        messageInputArea.style.display = 'block';
                    }
                }

            }
        }
        // ============================================
        // Image Preview Modal Functionality
        // ============================================

        let currentImageIndex = 0;
        let imageGallery = [];

        /**
         * Download image with original extension using Blob
         * This ensures the browser respects the original extension across all OS
         */
        window.downloadImage = function (url, filename) {
            if (!url) return;
            
            // If the URL is already a blob URL or base64, we can handle it directly
            if (url.startsWith('blob:') || url.startsWith('data:')) {
                const link = document.createElement('a');
                link.href = url;
                link.download = filename || 'image.jpg';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                return;
            }

            // For regular URLs, fetch as blob with 'force-cache' to ensure it's instant
            fetch(url, { cache: 'force-cache' })
                .then(response => response.blob())
                .then(blob => {
                    const blobUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = blobUrl;
                    link.download = filename || 'image.jpg';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    // Cleanup
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 100);
                })
                .catch(error => {
                    console.error('Download failed:', error);
                    // Fallback to simple download if fetch fails
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = filename || 'image.jpg';
                    link.target = '_blank';
                    link.click();
                });
        };

        // Open image preview modal
        window.openImagePreview = function (imageSrc, filename, allImages = []) {
            const modal = document.getElementById('imagePreviewModal');
            const previewImage = document.getElementById('previewImage');
            const filenameDisplay = document.getElementById('imagePreviewFilename');
            const downloadBtn = document.getElementById('downloadImageBtn');
            const prevBtn = document.getElementById('prevImageBtn');
            const nextBtn = document.getElementById('nextImageBtn');
            const counter = document.getElementById('imageCounter');

            // Set image gallery
            imageGallery = allImages.length > 0 ? allImages : [{
                src: imageSrc,
                filename: filename
            }];
            currentImageIndex = allImages.findIndex(img => img.src === imageSrc);
            if (currentImageIndex === -1) currentImageIndex = 0;

            // Display image and info
            previewImage.src = imageGallery[currentImageIndex].src;
            filenameDisplay.textContent = imageGallery[currentImageIndex].filename || 'Image';

            // Setup download button
            downloadBtn.onclick = () => {
                downloadImage(imageGallery[currentImageIndex].src, imageGallery[currentImageIndex].filename);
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
        window.closeImagePreview = function () {
            const modal = document.getElementById('imagePreviewModal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
            imageGallery = [];
        };

        // Navigate to previous image
        window.navigatePrevImage = function () {
            if (imageGallery.length <= 1) return;

            currentImageIndex = (currentImageIndex - 1 + imageGallery.length) % imageGallery.length;
            updatePreviewImage();
        };

        // Navigate to next image
        window.navigateNextImage = function () {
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
                downloadImage(imageGallery[currentImageIndex].src, imageGallery[currentImageIndex].filename);
            };
        }

        // Setup event listeners when DOM is ready
        document.addEventListener('DOMContentLoaded', function () {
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
            document.addEventListener('keydown', function (e) {
                const modal = document.getElementById('imagePreviewModal');
                if (!modal.classList.contains('active')) return;

                switch (e.key) {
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
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        closeImagePreview();
                    }
                });
            }
        });
    </script>

    <!-- Search Manager - Modular Search Functionality -->
    <script src="{{ asset('assets/js/conversation-search.js') }}?v={{ time() }}"></script>

    <!-- Conversation Selection Manager - Multi-select functionality -->
    <script src="{{ asset('js/conversation-selection-manager.js') }}?v={{ time() }}"></script>

    <script>
        // Initialize Selection Manager
        let selectionManager = null;

        document.addEventListener('DOMContentLoaded', function () {
            // Initialize the selection manager
            selectionManager = new ConversationSelectionManager();
            window.selectionManager = selectionManager;

            // Register callback for selection changes
            selectionManager.onSelectionChange(updateBulkActionsToolbar);

            // Restore selections if any exist
            if (selectionManager.hasSelections()) {
                updateBulkActionsToolbar({
                    selectedIds: selectionManager.getSelectedIds(),
                    count: selectionManager.getSelectedCount(),
                    selectionMode: true
                });
            }
        });

        /**
         * Handle individual conversation selection
         */
        function handleConversationSelect(conversationId, isChecked) {
            if (!selectionManager) return;

            selectionManager.toggleSelection(conversationId);

            // Update visual state
            const conversationItem = document.querySelector(`[data-conversation-id="${conversationId}"]`);
            if (conversationItem) {
                if (isChecked) {
                    conversationItem.classList.add('selected');
                } else {
                    conversationItem.classList.remove('selected');
                }
            }
        }

        /**
         * Update bulk actions toolbar visibility and content
         */
        function updateBulkActionsToolbar(state) {
            const toolbar = document.getElementById('bulkActionsToolbar');
            const countDisplay = document.getElementById('bulkActionsCount');
            const archiveBtn = document.getElementById('bulkArchiveBtn');
            const unarchiveBtn = document.getElementById('bulkUnarchiveBtn');

            if (!toolbar || !countDisplay) return;

            if (state.count > 0) {
                toolbar.style.display = 'block';
                countDisplay.textContent = `${state.count} selected`;

                // Show/hide archive/unarchive based on current filter
                const currentFilter = window.conversationChat?.currentFilter || 'mine';
                if (currentFilter === 'archived') {
                    archiveBtn.style.display = 'none';
                    unarchiveBtn.style.display = 'inline-block';
                } else {
                    archiveBtn.style.display = 'inline-block';
                    unarchiveBtn.style.display = 'none';
                }
            } else {
                toolbar.style.display = 'none';
            }
        }

        /**
         * Clear bulk selection
         */
        function clearBulkSelection() {
            if (!selectionManager) return;

            selectionManager.clearSelection();

            // Remove visual selection from all items
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('selected');
                const checkbox = item.querySelector('.conversation-checkbox');
                if (checkbox) checkbox.checked = false;
            });
        }

        /**
         * Bulk Archive Conversations
         */
        async function handleBulkArchive() {
            if (!selectionManager || !selectionManager.hasSelections()) {
                showNotification('Please select conversations first', 'warning');
                return;
            }

            const selectedIds = selectionManager.getSelectedIds();

            const result = await Swal.fire({
                title: 'Archive Conversations',
                text: `Are you sure you want to archive ${selectedIds.length} conversation(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, archive them!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            try {
                const response = await fetch('/conversations/api/conversations/bulk/archive', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ conversation_ids: selectedIds })
                });

                const data = await response.json();

                if (data.success || data.results?.success?.length > 0) {
                    const successCount = data.results?.success?.length || 0;
                    const failedCount = data.results?.failed?.length || 0;

                    showNotification(
                        `${successCount} conversation(s) archived successfully` +
                        (failedCount > 0 ? `, ${failedCount} failed` : ''),
                        failedCount > 0 ? 'warning' : 'success'
                    );

                    // Clear selections and reload
                    clearBulkSelection();
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification('Failed to archive conversations', 'error');
                }
            } catch (error) {
                console.error('Bulk archive error:', error);
                showNotification('Error archiving conversations', 'error');
            }
        }

        /**
         * Bulk Unarchive Conversations
         */
        async function handleBulkUnarchive() {
            if (!selectionManager || !selectionManager.hasSelections()) {
                showNotification('Please select conversations first', 'warning');
                return;
            }

            const selectedIds = selectionManager.getSelectedIds();

            const result = await Swal.fire({
                title: 'Unarchive Conversations',
                text: `Are you sure you want to unarchive ${selectedIds.length} conversation(s)?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, unarchive them!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            try {
                const response = await fetch('/conversations/api/conversations/bulk/unarchive', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ conversation_ids: selectedIds })
                });

                const data = await response.json();

                if (data.success || data.results?.success?.length > 0) {
                    const successCount = data.results?.success?.length || 0;
                    const failedCount = data.results?.failed?.length || 0;

                    showNotification(
                        `${successCount} conversation(s) unarchived successfully` +
                        (failedCount > 0 ? `, ${failedCount} failed` : ''),
                        failedCount > 0 ? 'warning' : 'success'
                    );

                    // Clear selections and reload
                    clearBulkSelection();
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);

                        // If the currently active conversation was unarchived, reload it to update UI (remove unarchive button)
                        if (window.conversationChat.activeConversation && selectedIds.includes(parseInt(window.conversationChat.activeConversation))) {
                            window.conversationChat.loadMessages(window.conversationChat.activeConversation);
                        }
                    }
                } else {
                    showNotification('Failed to unarchive conversations', 'error');
                }
            } catch (error) {
                console.error('Bulk unarchive error:', error);
                showNotification('Error unarchiving conversations', 'error');
            }
        }

        /**
         * Bulk Assign Tags
         */
        async function handleBulkAssignTags() {
            if (!selectionManager || !selectionManager.hasSelections()) {
                showNotification('Please select conversations first', 'warning');
                return;
            }

            // Open the existing assign tags modal but for bulk operation
            // Get available tags first
            try {
                const response = await fetch('/conversations/api/tags', {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();

                if (!data.success) {
                    showNotification('Failed to load tags', 'error');
                    return;
                }

                const tags = data.tags || [];

                if (tags.length === 0) {
                    showNotification('No tags available', 'warning');
                    console.warn('No tags found. Response:', data);
                    return;
                }

                // Show selection dialog
                const tagOptions = tags.reduce((acc, tag) => {
                    acc[tag.id] = tag.name;
                    return acc;
                }, {});

                const result = await Swal.fire({
                    title: 'Assign Tag to Selected Conversations',
                    input: 'select',
                    inputOptions: tagOptions,
                    inputPlaceholder: 'Select a tag',
                    showCancelButton: true,
                    confirmButtonText: 'Assign',
                    inputValidator: (value) => {
                        if (!value) {
                            return 'Please select a tag';
                        }
                    }
                });

                if (!result.isConfirmed || !result.value) return;

                const selectedIds = selectionManager.getSelectedIds();

                const bulkResponse = await fetch('/conversations/api/conversations/bulk/assign-tags', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        conversation_ids: selectedIds,
                        tag_ids: [parseInt(result.value)]
                    })
                });

                const bulkData = await bulkResponse.json();

                if (bulkData.success || bulkData.results?.success?.length > 0) {
                    const successCount = bulkData.results?.success?.length || 0;
                    const failedCount = bulkData.results?.failed?.length || 0;

                    showNotification(
                        `Tag assigned to ${successCount} conversation(s)` +
                        (failedCount > 0 ? `, ${failedCount} failed` : ''),
                        failedCount > 0 ? 'warning' : 'success'
                    );

                    clearBulkSelection();
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification('Failed to assign tags', 'error');
                }
            } catch (error) {
                console.error('Bulk assign tags error:', error);
                showNotification('Error assigning tags', 'error');
            }
        }

        /**
         * Bulk Assign Labels
         */
        async function handleBulkAssignLabels() {
            if (!selectionManager || !selectionManager.hasSelections()) {
                showNotification('Please select conversations first', 'warning');
                return;
            }

            // Get available labels
            try {
                const response = await fetch('/crm/labels/api/for-conversation', {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();

                if (!data.success) {
                    showNotification('Failed to load labels', 'error');
                    console.error('Label API error:', data);
                    return;
                }

                const labels = data.available_labels || [];

                if (labels.length === 0) {
                    showNotification('No labels available. Please create labels first.', 'warning');
                    console.warn('No labels found. Response:', data);
                    return;
                }

                // Create label options HTML with emoji and global badge
                const labelOptionsHtml = labels.map(label => {
                    const globalBadge = label.is_global ? ' (Global)' : '';
                    return `<option value="${label.id}" data-color="${label.color}" data-global="${label.is_global}">🏷️ ${label.name}${globalBadge}</option>`;
                }).join('');

                // Use Select2 with Bootstrap 5 theme (same as phone-input component)
                const result = await Swal.fire({
                    title: 'Assign Labels to Selected Conversations',
                    html: `
                                    <div style="text-align: left;">
                                        <label for="bulk-labels-select" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;">
                                            Select one or more labels:
                                        </label>
                                        <select id="bulk-labels-select" class="form-select" multiple style="width: 100%;">
                                            ${labelOptionsHtml}
                                        </select>
                                        <p style="color: #999; margin-top: 12px; font-size: 13px;">
                                            <i class="mdi mdi-information-outline"></i> Press or Hold Ctrl key to select multiple labels
                                        </p>
                                    </div>
                                `,
                    showCancelButton: true,
                    confirmButtonText: 'Assign Labels',
                    cancelButtonText: 'Cancel',
                    width: '550px',
                    didOpen: () => {
                        // Initialize Select2 with Bootstrap 5 theme (matching phone-input component)
                        $('#bulk-labels-select').select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            placeholder: 'Search and select labels...',
                            allowClear: true,
                            closeOnSelect: false,
                            templateResult: formatLabel,
                            templateSelection: formatLabelSelection
                        });

                        // Format label in dropdown with color and icon
                        function formatLabel(label) {
                            if (!label.id) {
                                return label.text;
                            }
                            const $label = $(label.element);
                            const color = $label.data('color') || '#8e83a3';
                            const isGlobal = $label.data('global');
                            const globalBadge = isGlobal ? ' <span style="font-size: 10px;">🌐</span>' : '';

                            return $(`
                                            <span>
                                                <i class="mdi mdi-label" style="color: ${color}; margin-right: 6px; font-size: 16px;"></i>
                                                <span>${label.text}</span>
                                            </span>
                                        `);
                        }

                        // Format selected label (shown in the select box)
                        function formatLabelSelection(label) {
                            if (!label.id) {
                                return label.text;
                            }
                            const $label = $(label.element);
                            const color = $label.data('color') || '#8e83a3';

                            return $(`
                                            <span>
                                                <i class="mdi mdi-label" style="color: ${color}; margin-right: 4px;"></i>
                                                ${label.text}
                                            </span>
                                        `);
                        }
                    },
                    preConfirm: () => {
                        const selectedValues = $('#bulk-labels-select').val();

                        if (!selectedValues || selectedValues.length === 0) {
                            Swal.showValidationMessage('Please select at least one label');
                            return false;
                        }
                        return selectedValues;
                    }
                });

                if (!result.isConfirmed || !result.value) return;

                const selectedIds = selectionManager.getSelectedIds();
                const labelIds = result.value.map(id => parseInt(id));

                const bulkResponse = await fetch('/conversations/api/conversations/bulk/assign-labels', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        conversation_ids: selectedIds,
                        label_ids: labelIds
                    })
                });

                const bulkData = await bulkResponse.json();

                if (bulkData.success || bulkData.results?.success?.length > 0) {
                    const successCount = bulkData.results?.success?.length || 0;
                    const failedCount = bulkData.results?.failed?.length || 0;

                    showNotification(
                        `${labelIds.length} label(s) assigned to ${successCount} conversation(s)` +
                        (failedCount > 0 ? `, ${failedCount} failed` : ''),
                        failedCount > 0 ? 'warning' : 'success'
                    );

                    clearBulkSelection();
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification('Failed to assign labels', 'error');
                }
            } catch (error) {
                console.error('Bulk assign labels error:', error);
                showNotification('Error assigning labels: ' + error.message, 'error');
            }
        }

        /**
         * Bulk Mark as Read
         */
        async function handleBulkMarkAsRead() {
            if (!selectionManager || !selectionManager.hasSelections()) {
                showNotification('Please select conversations first', 'warning');
                return;
            }

            const selectedIds = selectionManager.getSelectedIds();

            try {
                const response = await fetch('/conversations/api/conversations/bulk/mark-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ conversation_ids: selectedIds })
                });

                const data = await response.json();

                if (data.success || data.results?.success?.length > 0) {
                    const successCount = data.results?.success?.length || 0;
                    const failedCount = data.results?.failed?.length || 0;

                    showNotification(
                        `${successCount} conversation(s) marked as read` +
                        (failedCount > 0 ? `, ${failedCount} failed` : ''),
                        failedCount > 0 ? 'warning' : 'success'
                    );

                    clearBulkSelection();
                    if (window.conversationChat) {
                        window.conversationChat.loadConversations(window.conversationChat.currentChannel);
                    }
                } else {
                    showNotification('Failed to mark conversations as read', 'error');
                }
            } catch (error) {
                console.error('Bulk mark as read error:', error);
                showNotification('Error marking conversations as read', 'error');
            }
        }

        // Function to create a new Periskope group - opens modal
        async function createGroup() {
            try {
                // Check if we have a selected channel
                const selectedChannel = getCurrentChannel();
                if (!selectedChannel) {
                    showNotification('Please select a channel first', 'error');
                    console.log('No channel found');
                    return;
                }

                console.log('Selected channel:', selectedChannel);

                // Verify this is a Periskope channel
                const channelType = selectedChannel.type || '';
                console.log('Channel type:', channelType);

                // Check if channel type is empty, and if so, try to get it from page elements
                let finalChannelType = channelType;
                if (!finalChannelType) {
                    // Try to get channel type from other elements on the page
                    const channelTypeElement = document.querySelector('[data-channel-type], .channel-type, [data-type]');
                    if (channelTypeElement) {
                        finalChannelType = channelTypeElement.getAttribute('data-channel-type') ||
                                          channelTypeElement.getAttribute('data-type') ||
                                          channelTypeElement.textContent ||
                                          '';
                    }

                    // If still empty, look for any element containing 'WhatsApp - Peri'
                    if (!finalChannelType) {
                        const whatsappPeriElement = document.querySelector('*:not(script):not(style)');
                        if (whatsappPeriElement && whatsappPeriElement.textContent &&
                            whatsappPeriElement.textContent.includes('WhatsApp - Peri')) {
                            // Find the element that specifically contains 'WhatsApp - Peri'
                            const allElements = document.querySelectorAll('*:not(script):not(style)');
                            for (let i = 0; i < allElements.length; i++) {
                                const el = allElements[i];
                                if (el.textContent && el.textContent.includes('WhatsApp - Peri')) {
                                    finalChannelType = el.textContent.trim();
                                    break;
                                }
                            }
                        }
                    }
                }

                if (!finalChannelType || !finalChannelType.toLowerCase || !finalChannelType.toLowerCase().includes('peri')) {
                    // Additional check: look for any element that might indicate this is a Periskope channel
                    // Check if the channel type contains 'Peri' or 'Periskope' regardless of the full format like 'WhatsApp - Peri'
                    const fullChannelInfo = (finalChannelType + ' ' + (selectedChannel.id || '')).toLowerCase();
                    const isPeriskopeChannel = fullChannelInfo.includes('peri') ||
                                              fullChannelInfo.includes('periskope') ||
                                              fullChannelInfo.includes('whatsapp - peri') ||
                                              document.title.toLowerCase().includes('periskope') ||
                                              window.location.href.toLowerCase().includes('periskope');

                    if (isPeriskopeChannel) {
                        // If we know it's a Periskope channel but couldn't get the type, allow creation
                        console.log('Periskope channel detected, proceeding with group creation');
                    } else {
                        showNotification('Group creation is only supported for Periskope channels. Current channel type: ' + finalChannelType, 'error');
                        return;
                    }
                }

                // Store selected channel for use in modal
                window.selectedChannelForGroupCreation = selectedChannel;

                // Open the create group modal
                openCreateGroupModal();
            } catch (error) {
                console.error('Create group error:', error);
                showNotification('Error: ' + error.message, 'error');
            }
        }

        // Helper function to get current channel
        function getCurrentChannel() {
            // Try multiple methods to get the current channel

            // Method 1: Try to get from conversationChat object
            if (window.conversationChat && window.conversationChat.currentChannel) {
                return {
                    id: window.conversationChat.currentChannel,
                    type: window.conversationChat.currentChannelType || ''
                };
            }

            // Method 2: Try to get from URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            const channelId = urlParams.get('channel_id');
            if (channelId) {
                // Try to get the channel type from page elements
                const channelElement = document.querySelector(`[data-channel-id="${channelId}"]`);
                const channelType = channelElement ? channelElement.getAttribute('data-channel-type') : '';

                // Or try to get from a hidden input or data attribute on the page
                const channelTypeInput = document.querySelector('input[name="channel_type"]') ||
                                        document.querySelector('[data-channel-type]');
                if (channelTypeInput && !channelType) {
                    return { id: channelId, type: channelTypeInput.value || channelTypeInput.getAttribute('data-channel-type') || '' };
                }

                return { id: channelId, type: channelType || '' };
            }

            // Method 3: Try to get from selected element in channel selector
            const channelSelector = document.querySelector('#channel-selector') ||
                                   document.querySelector('select[name="channel"]') ||
                                   document.querySelector('.channel-selector');
            if (channelSelector && channelSelector.value) {
                // Look for data attributes in the selector options
                const selectedOption = channelSelector.options[channelSelector.selectedIndex];
                const channelType = selectedOption ?
                    (selectedOption.getAttribute('data-type') ||
                     selectedOption.getAttribute('data-channel-type') ||
                     selectedOption.dataset.type ||
                     selectedOption.dataset.channelType ||
                     '') : '';

                return {
                    id: channelSelector.value,
                    type: channelType
                };
            }

            // Method 4: Try to get from conversation data if on a specific conversation page
            const conversationDataElement = document.querySelector('[data-conversation-channel-id]');
            if (conversationDataElement) {
                return {
                    id: conversationDataElement.getAttribute('data-conversation-channel-id'),
                    type: conversationDataElement.getAttribute('data-conversation-channel-type') || ''
                };
            }

            // Method 5: Try to get from page data attributes or global variables
            if (typeof currentChannelId !== 'undefined' && typeof currentChannelType !== 'undefined') {
                return { id: currentChannelId, type: currentChannelType };
            }

            // Method 6: Try to get from the current conversation object if available
            if (window.conversationChat && window.conversationChat.currentConversation) {
                const conv = window.conversationChat.currentConversation;
                if (conv.channel_id && conv.channel_type) {
                    return { id: conv.channel_id, type: conv.channel_type };
                }
            }

            // Method 7: Check for active channel in the UI - look for elements that show active channel
            const activeChannelElements = document.querySelectorAll('[data-channel-active="true"], .channel.active, .channel-item.active');
            for (let i = 0; i < activeChannelElements.length; i++) {
                const el = activeChannelElements[i];
                const id = el.getAttribute('data-channel-id') ||
                         el.getAttribute('data-id') ||
                         el.getAttribute('id');
                const type = el.getAttribute('data-channel-type') ||
                           el.getAttribute('data-type') ||
                           '';
                if (id) {
                    return { id: id, type: type };
                }
            }

            // Method 8: Try to get from any element that might contain the channel information
            const channelElements = document.querySelectorAll('[data-channel-type], [data-type], .channel-type, .channel-name, .channel-item');
            for (let i = 0; i < channelElements.length; i++) {
                const el = channelElements[i];
                const type = el.getAttribute('data-channel-type') ||
                           el.getAttribute('data-type') ||
                           el.textContent ||
                           '';

                // If this element contains 'Peri' or 'Periskope', use the channel from nearby elements
                if (type.toLowerCase().includes('peri')) {
                    const id = el.getAttribute('data-channel-id') ||
                             el.closest('[data-channel-id]')?.getAttribute('data-channel-id') ||
                             '';
                    return { id: id, type: type };
                }
            }

            // Method 9: Look for any element containing 'WhatsApp - Peri' in its text
            const allElements = document.querySelectorAll('*');
            for (let i = 0; i < allElements.length; i++) {
                const el = allElements[i];
                if (el.textContent && el.textContent.includes('WhatsApp - Peri')) {
                    const id = el.getAttribute('data-channel-id') ||
                             el.closest('[data-channel-id]')?.getAttribute('data-channel-id') ||
                             '';
                    return { id: id, type: el.textContent.trim() };
                }
            }

            return null;
        }

        // Helper function to get auth token
        function getAuthToken() {
            // This assumes you have an auth token available
            // Adjust based on how your app manages authentication
            return localStorage.getItem('token') || sessionStorage.getItem('token') || '';
        }

        // ============================================
        // CREATE GROUP MODAL FUNCTIONS
        // ============================================

        // Global variables for create group modal
        let selectedMembers = [];
        let groupImageFile = null;
        let allPeriskopeClients = []; // Store all clients for filtering
        let filteredClients = []; // Store currently filtered clients

        // Open Create Group Modal
        function openCreateGroupModal() {
            const modal = document.getElementById('createGroupModal');
            if (modal) {
                modal.classList.add('show');
                resetCreateGroupForm();
                // Load all Periskope clients when modal opens
                loadAllPeriskopeClients();
            }
        }

        // Close Create Group Modal
        function closeCreateGroupModal() {
            const modal = document.getElementById('createGroupModal');
            if (modal) {
                modal.classList.remove('show');
            }
            resetCreateGroupForm();
        }

        // Reset form
        function resetCreateGroupForm() {
            document.getElementById('groupNameInput').value = '';
            document.getElementById('memberSearchInput').value = '';
            // Don't hide users list - it should be visible when clients are loaded
            // document.getElementById('usersList').style.display = 'none';
            document.getElementById('selectedMembersPreview').style.display = 'none';
            document.getElementById('groupNameError').textContent = '';
            document.getElementById('memberSearchError').textContent = '';
            document.getElementById('groupNameInput').classList.remove('is-invalid');
            document.getElementById('memberSearchInput').classList.remove('is-invalid');

            // Reset image preview
            const preview = document.getElementById('groupImagePreview');
            const img = document.getElementById('groupImagePreviewImg');
            preview.classList.remove('has-image');
            img.style.display = 'none';
            img.src = '';
            groupImageFile = null;

            // Reset client data
            allPeriskopeClients = [];
            filteredClients = [];
            selectedMembers = [];

            updateSelectedMembersPreview();
            updateCreateButtonState();
        }

        // Handle group image upload
        function handleGroupImageUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            // Validate file type
            if (!file.type.startsWith('image/')) {
                showNotification('Please select an image file', 'error');
                return;
            }

            // Validate file size (16MB max)
            if (file.size > 16 * 1024 * 1024) {
                showNotification('Image size must be less than 16MB', 'error');
                return;
            }

            groupImageFile = file;

            // Preview image
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('groupImagePreview');
                const img = document.getElementById('groupImagePreviewImg');
                preview.classList.add('has-image');
                img.style.display = 'block';
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }

        // Load all Periskope clients
        async function loadAllPeriskopeClients() {
            try {
                const response = await fetch('/crm/clients/api/periskope_clients', {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    allPeriskopeClients = data.users || [];  // Store all clients
                    filteredClients = [...allPeriskopeClients]; // Initialize filtered clients

                    console.log('Loaded clients:', allPeriskopeClients);
                    console.log('Number of clients loaded:', allPeriskopeClients.length);

                    displayUsers(filteredClients);  // Display all users

                    // Show the users list immediately
                    document.getElementById('usersList').style.display = 'block';
                } else {
                    console.error('Failed to load Periskope clients:', data.error || 'Unknown error');
                    document.getElementById('usersList').innerHTML = '<div class="text-center p-3 text-muted">Failed to load users</div>';
                    document.getElementById('usersList').style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading Periskope clients:', error);
                document.getElementById('usersList').innerHTML = '<div class="text-center p-3 text-muted">Error loading users</div>';
                document.getElementById('usersList').style.display = 'block';
            }
        }

        // Handle member search input
        let searchTimeout;
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('memberSearchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    const query = this.value.trim().toLowerCase();

                    // Filter clients based on search query
                    if (query.length === 0) {
                        // Show all clients
                        filteredClients = [...allPeriskopeClients];
                    } else {
                        // Filter by name or phone (case-insensitive)
                        filteredClients = allPeriskopeClients.filter(client => {
                            const name = (client.name || '').toString().toLowerCase();
                            const phone = (client.phone || '').toString().toLowerCase();
                            return name.includes(query) || phone.includes(query);
                        });
                    }

                    console.log('Search query:', query);
                    console.log('Filtered clients:', filteredClients);

                    // Display filtered results
                    displayUsers(filteredClients);

                    // Always show the users list
                    const usersList = document.getElementById('usersList');
                    usersList.style.display = 'block';

                    // Clear any error messages
                    document.getElementById('memberSearchError').textContent = '';
                    document.getElementById('memberSearchInput').classList.remove('is-invalid');
                });
            }
        });

        // Display users in the list
        function displayUsers(users) {
            const container = document.getElementById('usersList');

            console.log('Displaying users:', users);
            console.log('Container element:', container);

            if (users.length === 0) {
                const searchQuery = document.getElementById('memberSearchInput').value;
                const message = searchQuery ?
                    `<div class="text-center p-3 text-muted">No users found matching "${searchQuery}"</div>` :
                    '<div class="text-center p-3 text-muted">No users found</div>';
                container.innerHTML = message;
                return;
            }

            let html = '';
            users.forEach(user => {
                const isSelected = selectedMembers.some(m => m.id === user.id);  // Check if user is already selected
                const initials = getInitials(user.name || user.phone || 'U');  // Get initials for the avatar
                const displayName = user.name || 'Unknown';
                const displayPhone = user.phone || 'No phone number';

                html += `
                    <div class="user-item ${isSelected ? 'selected' : ''}" onclick="toggleUserSelection(${user.id}, '${displayName.replace(/'/g, "\'")}', '${displayPhone.replace(/'/g, "\'")}')">
                        <div class="user-avatar">${initials}</div>
                        <div class="user-info">
                            <div class="user-name">${displayName}</div>
                            <div class="user-phone">${displayPhone}</div>
                        </div>
                        <div class="user-checkbox">
                            <i class="mdi mdi-check"></i>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;

            // Ensure the users list is visible when there are results
            if (users.length > 0) {
                container.style.display = 'block';
            }
        }

        // Toggle user selection
        function toggleUserSelection(userId, userName, phone) {
            const index = selectedMembers.findIndex(m => m.id === userId);

            if (index > -1) {
                // Remove user from selection
                selectedMembers.splice(index, 1);
            } else {
                // Add user to selection
                selectedMembers.push({ id: userId, name: userName, phone: phone });
            }

            // Update UI and preview
            updateSelectedMembersPreview();
            updateCreateButtonState();

            // Re-render the user list
            displayUsers(filteredClients);
        }

        // Update selected members preview
       function updateSelectedMembersPreview() {
            const preview = document.getElementById('selectedMembersPreview');
            const list = document.getElementById('selectedMembersList');
            const count = document.getElementById('selectedCount');

            count.textContent = selectedMembers.length;

            if (selectedMembers.length === 0) {
                preview.style.display = 'none';
                return;
            }

            preview.style.display = 'block';

            let html = '';
            selectedMembers.forEach(member => {
                html += `
                    <div class="selected-member-badge">
                        ${member.name}
                        <span class="remove-member" onclick="removeSelectedMember(${member.id})">
                            <i class="mdi mdi-close"></i>
                        </span>
                    </div>
                `;
            });

            list.innerHTML = html;
        }

        // Remove selected member
        function removeSelectedMember(userId) {
            const index = selectedMembers.findIndex(m => m.id === userId);
            if (index > -1) {
                selectedMembers.splice(index, 1);
                updateSelectedMembersPreview();
                updateCreateButtonState();

                // Re-render the user list
                displayUsers(filteredClients);
            }
        }

        // Update create button state
        function updateCreateButtonState() {
            const groupName = document.getElementById('groupNameInput').value.trim();
            const isValid = groupName.length > 0 && selectedMembers.length >= 1;
            const button = document.getElementById('createGroupBtnModal');

            button.disabled = !isValid;
        }

        // Listen for group name input changes
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('memberSearchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();

                    // Filter clients based on the search query
                    filteredClients = allPeriskopeClients.filter(client =>
                        (client.name && client.name.toLowerCase().includes(query)) ||
                        (client.phone && client.phone.toLowerCase().includes(query))
                    );

                    // Display filtered users
                    displayUsers(filteredClients);

                    // Show the users list if there are matching results
                    const usersList = document.getElementById('usersList');
                    if (filteredClients.length > 0) {
                        usersList.style.display = 'block';
                        document.getElementById('memberSearchError').textContent = '';
                        document.getElementById('memberSearchInput').classList.remove('is-invalid');
                    } else {
                        usersList.style.display = 'block';
                        document.getElementById('usersList').innerHTML = '<div class="text-center p-3 text-muted">No matching users found</div>';
                    }
                });
            }
        });

        // Confirm create group
        // async function confirmCreateGroup() {
        //     console.log('Create group button clicked');
        //     console.log('Selected members:', selectedMembers);
        //     console.log('Selected channel:', window.selectedChannelForGroupCreation);

        //     // Validate form
        //     const groupName = document.getElementById('groupNameInput').value.trim();
        //     const memberSearch = document.getElementById('memberSearchInput').value.trim();

        //     console.log('Group name:', groupName);
        //     console.log('Selected members count:', selectedMembers.length);

        //     // Clear previous errors
        //     document.getElementById('groupNameError').textContent = '';
        //     document.getElementById('memberSearchError').textContent = '';
        //     document.getElementById('groupNameInput').classList.remove('is-invalid');
        //     document.getElementById('memberSearchInput').classList.remove('is-invalid');

        //     let hasError = false;

        //     // Validate group name
        //     if (!groupName) {
        //         document.getElementById('groupNameError').textContent = 'Group name is required';
        //         document.getElementById('groupNameInput').classList.add('is-invalid');
        //         hasError = true;
        //     }

        //     // Validate members
        //     if (selectedMembers.length < 1) {
        //         document.getElementById('memberSearchError').textContent = 'At least one member is required';
        //         document.getElementById('memberSearchInput').classList.add('is-invalid');
        //         hasError = true;
        //     }

        //     if (hasError) {
        //         console.log('Validation failed');
        //         return;
        //     }

        //     console.log('Validation passed, proceeding with group creation');

        //     // Check if user is authenticated
        //     // if (!window.userData || !window.userData.id) {
        //     //     // Try to reload user data
        //     //     try {
        //     //         const userResponse = await fetch('/api/user');
        //     //         if (userResponse.ok) {
        //     //             const user = await userResponse.json();
        //     //             window.userData = user;
        //     //         } else {
        //     //             throw new Error('User not authenticated');
        //     //         }
        //     //     } catch (userError) {
        //     //         showNotification('Please log in to create groups', 'error');
        //     //         window.location.href = '/login';
        //     //         return;
        //     //     }
        //     // }

        //     // Show loading
        //     console.log("hdkjdasfghadj");

        //     const loading = document.getElementById('createGroupLoading');
        //     const button = document.getElementById('createGroupBtnModal');
        //     loading.classList.add('show');
        //     button.disabled = true;
        //     button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Creating...';

        //     // try {
        //     //     // Prepare form data
        //     //     console.log("tyyuiuib");

        //     //     const formData = new FormData();
        //     //     formData.append('channel_id', window.selectedChannelForGroupCreation.id);
        //     //     formData.append('group_name', groupName);
        //     //     formData.append('participants', JSON.stringify(selectedMembers.map(m => m.phone)));

        //     //     if (groupImageFile) {
        //     //         formData.append('group_image', groupImageFile);
        //     //     }

        //     //     // Call API
        //     //     const response = await fetch('/api/periskope/create-group', {
        //     //         method: 'POST',
        //     //         headers: {
        //     //             'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
        //     //         },
        //     //         body: formData
        //     //     });

        //     //     const result = await response.json();

        //     //     if (result.success) {
        //     //         showNotification(`Group "${result.group_name}" created successfully`, 'success');
        //     //         closeCreateGroupModal();

        //     //         // Refresh conversations
        //     //         if (window.conversationChat) {
        //     //             window.conversationChat.loadConversations(window.selectedChannelForGroupCreation.id);
        //     //         }
        //     //     } else {
        //     //         showNotification(result.error || 'Failed to create group', 'error');
        //     //     }
        //     // } catch (error) {
        //     //     console.error('Create group error:', error);
        //     //     showNotification('Error creating group: ' + error.message, 'error');
        //     // } finally {
        //     //     // Hide loading
        //     //     loading.classList.remove('show');
        //     //     button.disabled = false;
        //     //     button.innerHTML = '<i class="mdi mdi-account-group"></i> Create Group';
        //     // }


        //     alert('ooo');
        // }

        async function confirmCreateGroup() {
        // Validate form data (group name and participants)
        const groupName = document.getElementById('groupNameInput').value.trim();
        const memberSearch = document.getElementById('memberSearchInput').value.trim();

        if (!groupName || selectedMembers.length < 1) {
            showNotification('Please fill all fields and select at least one member.', 'error');
            return;
        }

        const loading = document.getElementById('createGroupLoading');
        const button = document.getElementById('createGroupBtnModal');
        loading.classList.add('show');
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Creating...';

        try {
            // Prepare form data
            const formData = new FormData();
            formData.append('channel_id', window.selectedChannelForGroupCreation.id);
            formData.append('group_name', groupName);

            // Append each participant as an individual entry (raw array)
                selectedMembers.forEach(member => {
                    formData.append('participants[]', member.phone); // Note: We use 'participants[]' for array format
                });
            if (groupImageFile) {
                formData.append('group_image', groupImageFile);
            }

            // Define route
            let route = "{{route('conversations.api.periskope.create-group')}}";

            // Make the AJAX call
            $.ajax({
                url: route,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                data: formData,
                processData: false,  // Do not process the data
                contentType: false,  // Do not set content type for FormData
                success: function(response) {
                    if (response.success) {
                        showNotification(`Group "${response.group_name}" created successfully`, 'success');
                        closeCreateGroupModal();

                        // Refresh the conversation list or do other necessary actions
                        if (window.conversationChat) {
                            window.conversationChat.loadConversations(window.selectedChannelForGroupCreation.id);
                        }
                    } else {
                        console.error('Group creation failed:', response.error);
                        showNotification(response.error || 'Failed to create group', 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Create group error:', error);
                    showNotification('Error creating group: ' + error.message, 'error');
                },
                complete: function() {
                    loading.classList.remove('show');
                    button.disabled = false;
                    button.innerHTML = '<i class="mdi mdi-account-group"></i> Create Group';
                }
            });

        } catch (error) {
            console.error('Create group error:', error);
            showNotification('Error creating group: ' + error.message, 'error');
        }
    }
        // Helper function to get initials
        function getInitials(name) {
            if (!name) return 'U';
            if (/^\+?\d+$/.test(name.trim().replace(/\s/g, ''))) return 'U';
            const parts = name.trim().split(/\s+/);
            if (parts.length >= 2) {
                return (parts[0][0] || '').toUpperCase() + (parts[1][0] || '').toUpperCase();
            } else if (parts.length === 1 && parts[0].length >= 2) {
                return parts[0].substring(0, 2).toUpperCase();
            }
            return (parts[0][0] || 'U').toUpperCase();
        }


        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                const modal = document.getElementById('createGroupModal');
                if (modal && modal.classList.contains('show')) {
                    closeCreateGroupModal();
                }
            }
        });

        // Function to check if current user is admin in the group
        async function checkCurrentUserIsGroupAdmin() {
            // Check if we have conversation data and if current user is an admin
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) return false;

            const conversation = window.conversationChat?.allConversations?.find(c => c.id == conversationId);
            if (!conversation || !conversation.is_group_chat) return false;

            try {
                // Make an API call to check if the Periskope number is an admin in this group
                const response = await fetch(`{{ url('/conversations/api/conversation') }}/${conversationId}/org-membership`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });

                const data = await response.json();

                // The API returns org_is_member, but we need to check if they are an admin
                // For now, we'll assume if they're a member, they can manage (this would be enhanced in a real implementation)
                // We need to make another call to get the participant list and check admin status
                const participantsResponse = await fetch(`{{ url('/conversations/api/conversation') }}/${conversationId}/group-participants`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });

                const participantsData = await participantsResponse.json();

                if (participantsData.success && participantsData.participants) {
                    // This is a simplified check - in reality, we'd need to know the Periskope number
                    // and check if it's in the list with is_admin = true
                    // For now, we'll look for any internal participant who is an admin
                    const internalAdmin = participantsData.participants.find(p => p.is_internal && p.is_admin && p.is_active);
                    return !!internalAdmin;
                }

                return false;
            } catch (error) {
                console.error('Error checking if current user is group admin:', error);
                // Return false as default if we can't determine
                return false;
            }
        }

        // Synchronous wrapper for the async function
        function checkCurrentUserIsGroupAdmin() {
            // For now, we'll return true for demonstration purposes
            // In a real implementation, this would be properly implemented
            // For now, we'll just return true to enable the functionality
            return true; // Simplified for now
        }

        // ============================================
        // GROUP INFO: Add Participant - Client Selection System
        // Independent from Create Group modal. All IDs use gp_ prefix.
        // ============================================
        let gpAllClients = [];       // All loaded clients
        let gpFilteredClients = [];  // Currently filtered clients
        let gpSelectedMembers = [];  // Selected members to add

        // Load Periskope clients for the Group Info add participant form
        async function gpLoadClients() {
            const listEl = document.getElementById('gp_usersList');
            if (!listEl) return;

            listEl.style.display = 'block';
            listEl.innerHTML = '<div class="text-center p-3 text-muted"><i class="mdi mdi-loading mdi-spin"></i> Loading contacts...</div>';

            try {
                const response = await fetch('/crm/clients/api/periskope_clients', {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();

                if (data.success) {
                    gpAllClients = data.users || [];
                    gpFilteredClients = [...gpAllClients];
                    gpDisplayUsers(gpFilteredClients);
                } else {
                    listEl.innerHTML = '<div class="text-center p-3 text-muted">Failed to load contacts</div>';
                }
            } catch (error) {
                console.error('Error loading clients for group participant:', error);
                listEl.innerHTML = '<div class="text-center p-3 text-muted">Error loading contacts</div>';
            }
        }

        // Display users in the gp_ users list
        function gpDisplayUsers(users) {
            const container = document.getElementById('gp_usersList');
            if (!container) return;
            container.style.display = 'block';

            if (!users || users.length === 0) {
                const query = document.getElementById('gp_memberSearchInput')?.value || '';
                container.innerHTML = query
                    ? `<div class="text-center p-3 text-muted">No contacts matching "${query}"</div>`
                    : '<div class="text-center p-3 text-muted">No contacts found</div>';
                return;
            }

            let html = '';
            users.forEach(user => {
                const isSelected = gpSelectedMembers.some(m => m.id === user.id);
                const displayName = user.name || 'Unknown';
                const displayPhone = user.phone || 'No phone';
                const initials = getInitials(displayName);

                html += `
                    <div class="user-item ${isSelected ? 'selected' : ''}" onclick="gpToggleUserSelection(${user.id}, '${displayName.replace(/'/g, "\\'")}', '${displayPhone.replace(/'/g, "\\'")}')">
                        <div class="user-avatar">${initials}</div>
                        <div class="user-info">
                            <div class="user-name">${displayName}</div>
                            <div class="user-phone">${displayPhone}</div>
                        </div>
                        <div class="user-checkbox">
                            <i class="mdi mdi-check"></i>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        // Toggle user selection in the group participant list
        function gpToggleUserSelection(userId, userName, phone) {
            const index = gpSelectedMembers.findIndex(m => m.id === userId);
            if (index > -1) {
                gpSelectedMembers.splice(index, 1);
            } else {
                gpSelectedMembers.push({ id: userId, name: userName, phone: phone });
            }
            gpUpdateSelectedPreview();
            gpUpdateAddButtonState();
            gpDisplayUsers(gpFilteredClients);
        }

        // Update selected members preview badges
        function gpUpdateSelectedPreview() {
            const preview = document.getElementById('gp_selectedMembersPreview');
            const list = document.getElementById('gp_selectedMembersList');
            const count = document.getElementById('gp_selectedCount');
            if (!preview || !list || !count) return;

            count.textContent = gpSelectedMembers.length;

            if (gpSelectedMembers.length === 0) {
                preview.style.display = 'none';
                return;
            }

            preview.style.display = 'block';
            let html = '';
            gpSelectedMembers.forEach(member => {
                html += `
                    <div class="selected-member-badge">
                        ${member.name || member.phone}
                        <span class="remove-member" onclick="gpRemoveSelectedMember(${member.id})">
                            <i class="mdi mdi-close"></i>
                        </span>
                    </div>
                `;
            });
            list.innerHTML = html;
        }

        // Remove a selected member
        function gpRemoveSelectedMember(userId) {
            const index = gpSelectedMembers.findIndex(m => m.id === userId);
            if (index > -1) {
                gpSelectedMembers.splice(index, 1);
                gpUpdateSelectedPreview();
                gpUpdateAddButtonState();
                gpDisplayUsers(gpFilteredClients);
            }
        }

        // Update the "Add Selected" button state
        function gpUpdateAddButtonState() {
            const btn = document.getElementById('gp_addSelectedBtn');
            if (!btn) return;
            btn.disabled = gpSelectedMembers.length === 0;
            if (gpSelectedMembers.length > 0) {
                btn.innerHTML = `<i class="mdi mdi-account-plus"></i> Add ${gpSelectedMembers.length} Participant${gpSelectedMembers.length > 1 ? 's' : ''}`;
            } else {
                btn.innerHTML = '<i class="mdi mdi-account-plus"></i> Add Selected Participants';
            }
        }

        // Add a manual phone number to the selected list
        async function gpAddManualPhone() {
            const input = document.getElementById('newParticipantPhone');
            const phone = input?.value?.trim();
            if (!phone) {
                showNotification('Please enter a phone number', 'error');
                return;
            }

            // Basic format validation: + followed by 7-15 digits OR 10+ digits
            const cleanPhone = phone.replace(/[^0-9+]/g, '');
            const isValidFormat = cleanPhone.startsWith('+')
                ? /^\+[1-9]\d{6,14}$/.test(cleanPhone)
                : /^[1-9]\d{9,14}$/.test(cleanPhone);

            if (!isValidFormat) {
                showNotification('Invalid phone number format. Please use international format (e.g., +1234567890) or a 10-digit number.', 'error');
                return;
            }

            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            const addBtn = document.querySelector('#gp_manualPhoneSection button');
            const originalBtnHtml = addBtn ? addBtn.innerHTML : '';
            if (addBtn) {
                addBtn.disabled = true;
                addBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';
            }

            try {
                const response = await fetch(`{{ route('conversations.api.conversation.validate-participant', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        participant_phone: phone
                    })
                });
                const data = await response.json();

                if (addBtn) {
                    addBtn.disabled = false;
                    addBtn.innerHTML = originalBtnHtml;
                }
                if (data.success) {
                    const cleanPhone = data.phone;
                    const name = data.name || cleanPhone;
                    // Check if already added
                    if (gpSelectedMembers.some(m => m.phone === cleanPhone)) {
                        showNotification('This number is already selected', 'warning');
                        return;
                    }
                    // Use a negative timestamp as a unique pseudo-ID for manually entered phones
                    gpSelectedMembers.push({
                        id: -Date.now(),
                        name: name,
                        phone: cleanPhone
                    });

                    input.value = '';
                    gpUpdateSelectedPreview();
                    gpUpdateAddButtonState();

                    if (data.name) {
                        showNotification(`Found contact: ${data.name}`, 'success');
                    } else {
                        showNotification(`Added ${cleanPhone} to selection`, 'success');
                    }
                } else {
                    showNotification(data.error || 'Invalid phone number', 'error');
                }
            } catch (err) {
                if (addBtn) {
                    addBtn.disabled = false;
                    addBtn.innerHTML = originalBtnHtml;
                }
                console.error('Error validating phone:', err);
                showNotification('Error validating phone number', 'error');
            }
        }

        // Search handler for gp_ search input
        document.addEventListener('DOMContentLoaded', function() {
            const gpSearch = document.getElementById('gp_memberSearchInput');
            if (gpSearch) {
                gpSearch.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();
                    if (query.length === 0) {
                        gpFilteredClients = [...gpAllClients];
                    } else {
                        gpFilteredClients = gpAllClients.filter(client => {
                            const name = (client.name || '').toString().toLowerCase();
                            const phone = (client.phone || '').toString().toLowerCase();
                            return name.includes(query) || phone.includes(query);
                        });
                    }
                    gpDisplayUsers(gpFilteredClients);
                });
            }
        });

        // Reset the gp_ add participant form state
        function gpResetForm() {
            gpSelectedMembers = [];
            gpFilteredClients = [];
            gpAllClients = [];
            const searchInput = document.getElementById('gp_memberSearchInput');
            if (searchInput) searchInput.value = '';
            const phoneInput = document.getElementById('newParticipantPhone');
            if (phoneInput) phoneInput.value = '';
            const listEl = document.getElementById('gp_usersList');
            if (listEl) { listEl.style.display = 'none'; listEl.innerHTML = ''; }
            gpUpdateSelectedPreview();
            gpUpdateAddButtonState();
            const manualSection = document.getElementById('gp_manualPhoneSection');
            if (manualSection) manualSection.style.display = 'none';
        }

        // Auto-load clients when add participant form becomes visible
        const gpFormObserver = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const form = document.getElementById('addGroupParticipantForm');
                    if (form && form.style.display !== 'none') {
                        // Form became visible - load clients if not loaded
                        if (gpAllClients.length === 0) {
                            gpLoadClients();
                        }
                    }
                }
            });
        });
        document.addEventListener('DOMContentLoaded', function() {
            const gpForm = document.getElementById('addGroupParticipantForm');
            if (gpForm) {
                gpFormObserver.observe(gpForm, { attributes: true, attributeFilter: ['style'] });
            }
        });

        // Function to add a participant to the group (single phone)
        async function addToGroup(phoneNumber) {
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            if (!phoneNumber) {
                showNotification('Please enter a valid phone number', 'error');
                return;
            }

            try {
                const response = await fetch(`{{ route('conversations.api.conversation.add-participant', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        participant_phone: phoneNumber
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showNotification('Participant added to group successfully', 'success');
                    openGroupInfoModal();
                    // Refresh participants list for @mentions
                    if (window.conversationChat) {
                        window.conversationChat.fetchGroupParticipantsMap(conversationId);
                    }
                } else {
                    showNotification(data.error || 'Failed to add participant to group', 'error');
                }
            } catch (error) {
                console.error('Error adding participant to group:', error);
                showNotification('Error adding participant to group: ' + error.message, 'error');
            }
        }

        // Function to remove a participant from the group
        async function removeFromGroup(phoneNumber, participantName) {
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            if (!phoneNumber) {
                showNotification('Invalid participant', 'error');
                return;
            }

            if (!confirm(`Are you sure you want to remove ${participantName || phoneNumber} from the group?`)) {
                return;
            }

            try {
                $.ajax({
                    url: `{{ route('conversations.api.conversation.remove-participant', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId),
                    type: "POST",
                    data: {
                        participant_phone: phoneNumber
                    },
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    dataType: "json",
                    success: function (data) {
                        if (data.success) {
                            showNotification('Participant removed from group successfully', 'success');
                            openGroupInfoModal();
                            // Refresh participants list for @mentions
                            if (window.conversationChat) {
                                window.conversationChat.fetchGroupParticipantsMap(conversationId);
                            }
                        } else {
                            showNotification(data.error || 'Failed to remove participant from group', 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("Error removing participant from group:", xhr.responseText || error);
                        let message = "Error removing participant from group";
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.message) message = res.message;
                        } catch (e) {}
                        showNotification(message, 'error');
                    }
                });
            } catch (error) {
                console.error('Error removing participant from group:', error);
                showNotification('Error removing participant from group: ' + error.message, 'error');
            }
        }

        // Function to promote a participant to admin
        async function promoteToAdmin(phoneNumber, participantName) {
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            if (!phoneNumber) {
                showNotification('Invalid participant', 'error');
                return;
            }

            if (!confirm(`Are you sure you want to promote ${participantName || phoneNumber} to admin?`)) {
                return;
            }

            try {
                $.ajax({
                    url: `{{ route('conversations.api.conversation.promote-admin', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId),
                    type: "POST",
                    data: {
                        participant_phone: phoneNumber
                    },
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    dataType: "json",
                    success: function (data) {
                        if (data.success) {
                            showNotification('Participant promoted to admin successfully', 'success');
                            openGroupInfoModal();
                            // Refresh participants list for @mentions
                            if (window.conversationChat) {
                                window.conversationChat.fetchGroupParticipantsMap(conversationId);
                            }
                        } else {
                            showNotification(data.error || 'Failed to promote participant to admin', 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("Error promoting participant to admin:", xhr.responseText || error);
                        let message = "Error promoting participant to admin";
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.message) message = res.message;
                        } catch (e) {}
                        showNotification(message, 'error');
                    }
                });
            } catch (error) {
                console.error('Error promoting participant to admin:', error);
                showNotification('Error promoting participant to admin: ' + error.message, 'error');
            }
        }

        // Function to revoke admin status from a participant
        async function revokeAdmin(phoneNumber, participantName) {
            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            if (!phoneNumber) {
                showNotification('Invalid participant', 'error');
                return;
            }

            if (!confirm(`Are you sure you want to revoke admin status from ${participantName || phoneNumber}?`)) {
                return;
            }

            try {
                $.ajax({
                    url: `{{ route('conversations.api.conversation.demote-admin', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId),
                    type: "POST",
                    data: {
                        participant_phone: phoneNumber
                    },
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    dataType: "json",
                    success: function (data) {
                        if (data.success) {
                            showNotification('Admin status revoked successfully', 'success');
                            openGroupInfoModal();
                            // Refresh participants list for @mentions
                            if (window.conversationChat) {
                                window.conversationChat.fetchGroupParticipantsMap(conversationId);
                            }
                        } else {
                            showNotification(data.error || 'Failed to revoke admin status', 'error');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error("Error revoking admin status:", xhr.responseText || error);
                        let message = "Error revoking admin status";
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.message) message = res.message;
                            if (res.error) message = res.error;
                        } catch (e) {}
                        showNotification(message, 'error');
                    }
                });
            } catch (error) {
                console.error('Error revoking admin status:', error);
                showNotification('Error revoking admin status: ' + error.message, 'error');
            }
        }

        // Handle adding selected participants via the form (batch)
        async function handleAddParticipant() {
            if (gpSelectedMembers.length === 0) {
                showNotification('Please select at least one participant to add', 'error');
                return;
            }

            const conversationId = window.conversationChat?.activeConversation;
            if (!conversationId) {
                showNotification('No active conversation', 'error');
                return;
            }

            const addBtn = document.getElementById('gp_addSelectedBtn');
            const originalBtnHtml = addBtn ? addBtn.innerHTML : '';
            if (addBtn) {
                addBtn.disabled = true;
                addBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Adding...';
            }

            let successCount = 0;
            let failCount = 0;
            let lastError = null;
            const totalCount = gpSelectedMembers.length;

            try {
                for (const member of gpSelectedMembers) {
                    const phoneNumber = member.phone;
                    if (!phoneNumber) { failCount++; continue; }

                    // Clean the phone number
                    const cleanNumber = phoneNumber.replace(/[\s\-()]/g, '');

                    try {
                        const response = await fetch(`{{ route('conversations.api.conversation.add-participant', ['conversation' => '__CONVID__']) }}`.replace('__CONVID__', conversationId), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify({
                                participant_phone: cleanNumber
                            })
                        });

                        const data = await response.json();
                        if (data.success) {
                            successCount++;
                        } else {
                            failCount++;
                            lastError = data.error;
                            console.error(`Failed to add ${phoneNumber}:`, data.error);
                        }
                    } catch (err) {
                        failCount++;
                        lastError = err.message;
                        console.error(`Error adding ${phoneNumber}:`, err);
                    }

                    // Update progress on the button
                    if (addBtn && totalCount > 1) {
                        addBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status"></span> Adding ${successCount + failCount}/${totalCount}...`;
                    }
                }

                // Show result notification
                if (successCount > 0 && failCount === 0) {
                    showNotification(`${successCount} participant${successCount > 1 ? 's' : ''} added successfully`, 'success');
                } else if (successCount > 0 && failCount > 0) {
                    showNotification(`${successCount} added, ${failCount} failed. ${lastError ? 'Last error: ' + lastError : ''}`, 'warning');
                } else if (failCount > 0) {
                    // If only one failed, show the specific error
                    if (totalCount === 1 && lastError) {
                        showNotification(lastError, 'error');
                    } else {
                        showNotification('Failed to add participants', 'error');
                    }
                }

                // Reset form and refresh the participants list
                gpResetForm();
                openGroupInfoModal();

            } catch (error) {
                console.error('Error adding participants to group:', error);
                showNotification('Error adding participants: ' + error.message, 'error');
            } finally {
                if (addBtn) {
                    addBtn.disabled = false;
                    addBtn.innerHTML = originalBtnHtml;
                }
            }
        }
    </script>
@endpush
