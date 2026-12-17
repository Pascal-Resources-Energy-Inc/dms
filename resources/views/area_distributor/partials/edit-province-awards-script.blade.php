        const provinceLocationUrl = modal.dataset.provinceLocationUrl;
        const provinceLocationRequests = new Map();
        function awardLocations(region = '') {
            const url = provinceLocationUrl + (region ? '?region=' + encodeURIComponent(region) : '');
            if (!provinceLocationRequests.has(url)) {
                provinceLocationRequests.set(url, fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(response => { if (!response.ok) throw new Error('Locations unavailable'); return response.json(); })
                    .then(response => { if (!Array.isArray(response.locations)) throw new Error('Invalid locations'); return response.locations; })
                    .catch(error => { provinceLocationRequests.delete(url); throw error; }));
            }
            return provinceLocationRequests.get(url);
        }
        function updateAwardSelect(select) {
            if (window.jQuery) window.jQuery(select).trigger('change.select2');
        }
        function setAwardOptions(select, options, placeholder, value = '') {
            select.textContent = '';
            select.add(new Option(placeholder, ''));
            options.forEach(option => select.add(new Option(option.name, option.code)));
            select.value = value;
            updateAwardSelect(select);
        }
        function refreshProvinceChoices() {
            if (!provinceLocationUrl) return;
            const rows = Array.from(modal.querySelectorAll('[data-project-row]'));
            rows.forEach(row => {
                const own = row.querySelector('.ad-row-province');
                const project = row.querySelector('.ad-row-project-value').value;
                Array.from(own.options).forEach(option => {
                    option.disabled = !!option.value && option.value !== own.value && rows.some(other => other !== row
                        && other.querySelector('.ad-row-project-value').value === project
                        && other.querySelector('.ad-row-province').value === option.value);
                });
                updateAwardSelect(own);
            });
        }
        function updateProvinceTitle(row) {
            const region = row.querySelector('.ad-row-region'), province = row.querySelector('.ad-row-province');
            const name = region.value && province.value
                ? province.options[province.selectedIndex].text + ' \u2014 ' + region.options[region.selectedIndex].text : '';
            row.querySelector('.ad-row-area-name').value = name;
            row.querySelector('.ad-award-row-title').textContent = name || 'New province';
        }
        async function loadAwardProvinces(row, keepSelection = false) {
            const region = row.querySelector('.ad-row-region'), province = row.querySelector('.ad-row-province');
            const selected = keepSelection ? province.value : '';
            const version = Number(row.dataset.locationVersion || 0) + 1;
            row.dataset.locationVersion = version;
            province.disabled = true;
            if (!keepSelection) { setAwardOptions(province, [], 'Select province'); updateProvinceTitle(row); refreshProvinceChoices(); }
            updateAwardSelect(province);
            const status = row.querySelector('.ad-award-province-status');
            status.textContent = region.value ? 'Loading provinces...' : 'Choose a region to see its provinces.';
            if (!region.value) return;
            try {
                const options = await awardLocations(region.value);
                if (!row.isConnected || Number(row.dataset.locationVersion) !== version) return;
                setAwardOptions(province, options, 'Select province', selected);
                province.disabled = false; updateAwardSelect(province);
                status.textContent = 'Entire province is covered.';
                updateProvinceTitle(row);
                refreshProvinceChoices();
            } catch (error) {
                if (!row.isConnected || Number(row.dataset.locationVersion) !== version) return;
                status.textContent = 'Could not load provinces. Select Retry locations above.';
                modal.querySelector('.ad-province-retry').hidden = false;
            }
        }
        async function loadAwardRegions(scope = modal) {
            if (!provinceLocationUrl) return;
            const status = modal.querySelector('.ad-province-location-status'), retry = modal.querySelector('.ad-province-retry');
            status.textContent = 'Loading regions...'; retry.hidden = true;
            try {
                const options = await awardLocations();
                scope.querySelectorAll('.ad-row-region').forEach(region => {
                    setAwardOptions(region, options, 'Select region', region.value);
                    if (region.value) loadAwardProvinces(region.closest('[data-project-row]'), true);
                });
                status.textContent = '';
                return true;
            } catch (error) {
                status.textContent = 'Locations could not be loaded. Please retry.'; retry.hidden = false;
                return false;
            }
        }
        if (provinceLocationUrl) {
            const changeRegion = event => loadAwardProvinces(event.target.closest('[data-project-row]'));
            const changeProvince = event => { updateProvinceTitle(event.target.closest('[data-project-row]')); refreshProvinceChoices(); };
            if (window.jQuery) {
                window.jQuery(modal).on('change.provinceAwards', '.ad-row-region', changeRegion)
                    .on('change.provinceAwards', '.ad-row-province', changeProvince);
            } else {
                modal.addEventListener('change', event => {
                    if (event.target.matches('.ad-row-region')) changeRegion(event);
                    if (event.target.matches('.ad-row-province')) changeProvince(event);
                });
            }
            modal.querySelector('.ad-province-retry').addEventListener('click', () => loadAwardRegions());
        }
