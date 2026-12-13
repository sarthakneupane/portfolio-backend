import { App as AntApp, ConfigProvider } from 'antd';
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
