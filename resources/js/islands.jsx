import { App as AntApp, ConfigProvider, theme as antTheme } from 'antd';
import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import BlockEditor from './islands/BlockEditor';
import MediaGalleryPicker from './islands/MediaGalleryPicker';
import MediaLibrary from './islands/MediaLibrary';
import MediaPicker from './islands/MediaPicker';
import SortableList from './islands/SortableList';
import TagsInput from './islands/TagsInput';

// name used in <x-island name="..."> → React component
const registry = {
    'block-editor': BlockEditor,
    'media-gallery-picker': MediaGalleryPicker,
    'media-library': MediaLibrary,
    'media-picker': MediaPicker,
    'sortable-list': SortableList,
    'tags-input': TagsInput,
};

function buildTheme(dark) {
    return {
        algorithm: dark ? antTheme.darkAlgorithm : antTheme.defaultAlgorithm,
        token: {
            colorPrimary: dark ? '#f97316' : '#c2410c',
            colorBgContainer: dark ? '#16161a' : '#ffffff',
            colorBgElevated: dark ? '#27272a' : '#ffffff',
            colorBorder: dark ? '#27272a' : '#e4e4e7',
            borderRadius: 8,
            fontFamily: "'Geist', ui-sans-serif, system-ui, sans-serif",
        },
    };
}

function Themed({ children }) {
    const [dark, setDark] = useState(() => document.documentElement.classList.contains('dark'));
    useEffect(() => {
        const onChange = (event) => setDark(event.detail.dark);
        window.addEventListener('admin-theme-change', onChange);
        return () => window.removeEventListener('admin-theme-change', onChange);
    }, []);
    return <ConfigProvider theme={buildTheme(dark)}>{children}</ConfigProvider>;
}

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
            <Themed>
                <AntApp>
                    <Component {...props} />
                </AntApp>
            </Themed>,
        );
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}
