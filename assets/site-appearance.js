'use strict';
(() => {
    const form = document.getElementById('appearance-form');
    const preview = document.querySelector('.appearance-example');
    const status = document.getElementById('appearance-status');
    const saved = JSON.parse(form.dataset.saved);
    const defaults = JSON.parse(form.dataset.defaults);
    const control = key => form.elements.namedItem('appearance[' + key + ']');
    const styles = {panel_border: '--site-panel-border', control_border: '--site-control-border', radius: '--site-radius'};
    const artStyles = [...form.querySelectorAll('[name="appearance[art_styles][]"]')];
    const pattern = form.querySelector('.example-stripe-preview');
    const themeColors = document.getElementById('prompt-theme-colors');
    const colorRow = document.getElementById('virtuoso-colors');
    const motion = document.getElementById('prompt-motion');
    const enabled = control('examples_enabled');
    const intensity = control('examples_intensity');
    function read(key) {
        if (key === 'prompt_theme_colors') return Number(themeColors.checked);
        if (key === 'prompt_motion') return Number(motion.checked);
        if (key === 'examples_enabled') return Number(enabled.checked);
        if (key === 'prompt_opacity' || key === 'examples_intensity' || Object.hasOwn(styles, key)) return control(key).valueAsNumber;
        return control(key).value;
    }
    let dirty = false;
    let publishing = false;

    function update() {
        const sky=form.querySelector('.prompt-sky');
        sky.dataset.effect=control('prompt_effect').value;
        colorRow.hidden = sky.dataset.effect !== 'virtuoso';
        const colors = themeColors.checked ? 'on' : 'off';
        if (sky.dataset.themeColors !== colors) sky.dataset.themeColors = colors;
        const state = motion.checked ? 'on' : 'off';
        if (sky.dataset.motion !== state) sky.dataset.motion = state;
        const opacity=control('prompt_opacity').value+'%';
        sky.style.setProperty('--sky-opacity',opacity);
        form.querySelector('output[for="prompt-opacity"]').value=opacity;
        preview.dataset.navigation = control('navigation').value;
        preview.dataset.shadow = control('shadow').value;
        for (const [key, property] of Object.entries(styles)) {
            const input = control(key);
            const value = input.validity.valid ? input.valueAsNumber : saved[key];
            preview.style.setProperty(property, value + 'px');
        }
        pattern.dataset.exampleStripes = enabled.checked ? control('examples_style').value : 'off';
        pattern.style.setProperty('--stripe-intensity', intensity.value);
        form.querySelector('output[for="examples-intensity"]').value = intensity.value + '%';
        dirty = Object.keys(saved).some(key => key==='art_styles'
            ? artStyles.some(box=>box.checked!==saved.art_styles.includes(box.value))
            : read(key)!==saved[key]);
        status.textContent = dirty ? status.dataset.draftText : status.dataset.savedText;
    }

    form.addEventListener('input', update);
    form.addEventListener('submit', () => { publishing = true; });
    document.getElementById('reset-appearance').addEventListener('click', () => {
        for (const [key, value] of Object.entries(defaults)) {
            if (key === 'art_styles') artStyles.forEach(box=>box.checked=value.includes(box.value));
            else if (key === 'prompt_theme_colors') themeColors.checked = Boolean(value);
            else if (key === 'prompt_motion') motion.checked = Boolean(value);
            else if (key === 'examples_enabled') enabled.checked = Boolean(value);
            else control(key).value = String(value);
        }
        update();
    });
    window.addEventListener('beforeunload', event => {
        if (dirty && !publishing) event.preventDefault();
    });
    update();
})();
