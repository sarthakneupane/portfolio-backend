import { App as AntApp, ConfigProvider } from 'antd';
import { createRoot } from 'react-dom/client';

// name used in <x-island name="..."> → React component
const registry = {};

const theme = {
    token: {
        colorPrimary: '#2563eb',
        borderRadius: 8,
        fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif",
    },
};

export function registerIslands(components) {
    Object.assign(registry, components);
    mount();
}

function mount() {
    document.querySelectorAll('[data-island]').forEach((element) => {
        const Component = registry[element.dataset.island];
        if (!Component || element.dataset.mounted) return;
        element.dataset.mounted = '1';
        const props = JSON.parse(element.dataset.props || '{}');
        createRoot(element).render(
            <ConfigProvider theme={theme}>
                <AntApp>
                    <Component {...props} />
                </AntApp>
            </ConfigProvider>,
        );
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}
