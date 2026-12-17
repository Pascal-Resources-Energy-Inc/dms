        const newUserProvinceUrl = @json(route('users.award-locations'));
        const newUserProvinceRequests = new Map();
        function isNewUserProvinceAward() {
            return roleFilter.val() === 'Provincial Distributor' && !isDistributorPersonnel();
        }
        function newUserAwardLocations(region = '') {
            const url = newUserProvinceUrl + (region ? '?region=' + encodeURIComponent(region) : '');
            if (!newUserProvinceRequests.has(url)) {
                const request = $.getJSON(url).then(response => {
                    if (!Array.isArray(response.locations)) throw new Error('Invalid locations');
                    return response.locations;
                });
                request.fail(() => newUserProvinceRequests.delete(url));
                newUserProvinceRequests.set(url, request);
            }
            return newUserProvinceRequests.get(url);
        }
        function setNewUserAwardOptions(select, options, placeholder, selected = '') {
            select.textContent = '';
            select.add(new Option(placeholder, ''));
            options.forEach(option => select.add(new Option(option.name, option.code)));
            select.value = selected || '';
            $(select).trigger('change.select2');
        }
        function refreshNewUserProvinceChoices() {
            if (!isNewUserProvinceAward()) return;
            const selects = projectRows.find('.new-user-award-province').toArray();
            const selected = selects.map(select => select.value).filter(Boolean);
            selects.forEach(select => {
                Array.from(select.options).forEach(option => {
                    option.disabled = !!option.value && option.value !== select.value && selected.includes(option.value);
                });
                $(select).trigger('change.select2');
            });
        }
        function loadNewUserAwardProvinces($row, keepSelection = false) {
            const $region = $row.find('.new-user-award-region'), $province = $row.find('.new-user-award-province');
            const region = $region.val(), selected = keepSelection ? $province.val() : '';
            const version = Number($row.data('province-request') || 0) + 1;
            $row.data('province-request', version).data('province-ready-for', '');
            $province.prop('disabled', true).trigger('change.select2');
            if (!keepSelection) { setNewUserAwardOptions($province[0], [], 'Select province'); refreshNewUserProvinceChoices(); }
            const status = $row.find('.new-user-province-row-status');
            status.text(region ? 'Loading provinces...' : 'Choose a region to see its provinces.');
            if (!region) return;
            newUserAwardLocations(region).done(options => {
                if (!$row[0].isConnected || !isNewUserProvinceAward() || Number($row.data('province-request')) !== version) return;
                setNewUserAwardOptions($province[0], options, 'Select province', selected);
                $row.data('province-ready-for', region);
                $province.prop('disabled', false).trigger('change.select2');
                status.text('Entire province is covered.');
                refreshNewUserProvinceChoices();
            }).fail(() => {
                if (!$row[0].isConnected || !isNewUserProvinceAward() || Number($row.data('province-request')) !== version) return;
                status.text('Could not load provinces. Select Retry locations above.');
                $('#retryNewUserProvinces').prop('hidden', false);
            });
        }
        function loadNewUserAwardRegions($scope = projectRows) {
            if (!isNewUserProvinceAward()) return;
            const $rows = $scope.is('.project-row') ? $scope : $scope.find('.project-row');
            const status = $('#newUserProvinceStatus');
            status.text('Loading regions...'); $('#retryNewUserProvinces').prop('hidden', true);
            $rows.find('.new-user-award-region').prop('disabled', true).trigger('change.select2');
            newUserAwardLocations().done(options => {
                if (!isNewUserProvinceAward()) return;
                $rows.each(function () {
                    if (!this.isConnected) return;
                    const $row = $(this), region = $row.find('.new-user-award-region')[0];
                    setNewUserAwardOptions(region, options, 'Select region', region.value);
                    $row.data('award-regions-loaded', true);
                    $(region).prop('disabled', false).trigger('change.select2');
                    if (region.value) loadNewUserAwardProvinces($row, true);
                });
                status.text('');
            }).fail(() => {
                if (!isNewUserProvinceAward()) return;
                status.text('Locations could not be loaded. Please retry.');
                $('#retryNewUserProvinces').prop('hidden', false);
            });
        }
        function syncNewUserAwardMode($row) {
            const provinceMode = isNewUserProvinceAward(), previous = $row.data('award-mode');
            const enabled = !isDistributorPersonnel() && canHaveAwardedAreas(roleFilter.val());
            $row.data('award-mode', provinceMode ? 'province' : 'area').toggleClass('is-province-award', provinceMode);
            $row.find('.area-row-kind').text(provinceMode ? 'Province' : 'Area');
            $row.find('.remove-row').attr('aria-label', provinceMode ? 'Remove awarded province' : 'Remove awarded area');
            $row.find('.project-area').toggle(!provinceMode).find('select').prop('disabled', !enabled || provinceMode).prop('required', enabled && !provinceMode);
            $row.find('.new-user-province-fields').prop('hidden', !provinceMode);
            const $region = $row.find('.new-user-award-region'), $province = $row.find('.new-user-award-province');
            $region.prop('required', provinceMode).prop('disabled', !provinceMode || !$row.data('award-regions-loaded')).trigger('change.select2');
            $province.prop('required', provinceMode).prop('disabled', !provinceMode || !$region.val() || $row.data('province-ready-for') !== $region.val()).trigger('change.select2');
            $('#newUserProvinceNotice').prop('hidden', !provinceMode);
            $('#newUserProvinceMode').val(provinceMode ? '1' : '0').prop('disabled', !provinceMode);
            if (previous !== (provinceMode ? 'province' : 'area')) {
                initializeAwardedAreaSearch($row);
                if (provinceMode) loadNewUserAwardRegions($row);
                else $row.data('province-request', Number($row.data('province-request') || 0) + 1);
            }
        }
        projectRows.on('change', '.new-user-award-region', function () { loadNewUserAwardProvinces($(this).closest('.project-row')); });
        projectRows.on('change', '.new-user-award-province', refreshNewUserProvinceChoices);
        $('#retryNewUserProvinces').on('click', function () { loadNewUserAwardRegions(); });
