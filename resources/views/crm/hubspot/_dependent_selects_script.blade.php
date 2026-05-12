@push('scripts')
<script>
    window.hubspotSetupDependentSelect = window.hubspotSetupDependentSelect || function(options) {
        const settings = Object.assign({
            parentSelector: null,
            childSelector: null,
            itemsByParent: {},
            placeholder: 'Select',
            helpSelector: null,
            helpEmpty: 'Select a parent first to see available options',
            helpNoItems: 'No options available',
            helpHasItems: 'Select an option',
            selectedId: '',
            triggerChange: false,
        }, options || {});

        const $parent = $(settings.parentSelector);
        const $child = $(settings.childSelector);
        const $help = settings.helpSelector ? $(settings.helpSelector) : $();

        if (!$parent.length || !$child.length) {
            return;
        }

        function populateChild(parentId, preserveSelection) {
            $child.empty();
            $child.append(new Option(settings.placeholder, ''));

            if (!parentId) {
                $child.prop('disabled', true);
                if ($help.length) {
                    $help.text(settings.helpEmpty);
                }
                if (settings.triggerChange) {
                    $child.trigger('change');
                }
                return;
            }

            const items = settings.itemsByParent[parentId] || [];
            items.forEach((item) => {
                $child.append(new Option(item.name, item.id));
            });

            $child.prop('disabled', false);
            if ($help.length) {
                $help.text(items.length ? settings.helpHasItems : settings.helpNoItems);
            }

            if (preserveSelection && settings.selectedId) {
                $child.val(String(settings.selectedId));
            }

            if (settings.triggerChange) {
                $child.trigger('change');
            }
        }

        $parent.on('change', function() {
            populateChild($(this).val(), false);
        });

        populateChild($parent.val(), true);
    };
</script>
@endpush
@push('scripts')
<script>
if (!window.hubspotSetupDependentSelect) {
    window.hubspotSetupDependentSelect = function ({
        parentSelector,
        childSelector,
        itemsByParent,
        placeholder,
        helpSelector,
        helpEmpty,
        helpNoItems,
        helpHasItems,
        selectedId,
        triggerChange = false,
    }) {
        const $parent = $(parentSelector);
        const $child = $(childSelector);
        if (!$parent.length || !$child.length) {
            return;
        }
        const $help = helpSelector ? $(helpSelector) : $();

        function populate(childParentId, preserveSelection) {
            $child.empty();
            $child.append(new Option(placeholder, ''));

            if (!childParentId) {
                $child.prop('disabled', true);
                if ($help.length) {
                    $help.text(helpEmpty);
                }
                if (triggerChange) {
                    $child.trigger('change');
                }
                return;
            }

            const items = itemsByParent[childParentId] || [];
            items.forEach((item) => {
                $child.append(new Option(item.name, item.id));
            });

            $child.prop('disabled', false);
            if ($help.length) {
                $help.text(items.length ? helpHasItems : helpNoItems);
            }

            if (preserveSelection && selectedId) {
                $child.val(String(selectedId));
            }
            if (triggerChange) {
                $child.trigger('change');
            }
        }

        $parent.on('change', function () {
            populate($(this).val(), false);
        });

        populate($parent.val(), true);
    };
}
</script>
@endpush

