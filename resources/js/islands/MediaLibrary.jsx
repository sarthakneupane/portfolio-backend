import { App, Button, Descriptions, Drawer, Flex, Input, List } from 'antd';
import { useState } from 'react';
import { request } from '../api';
import MediaBrowser from './MediaBrowser';

const formatBytes = (bytes) => (bytes > 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.ceil(bytes / 1024)} KB`);

/** Full media manager: browse, upload, edit alt text, see usages, delete when unused. */
export default function MediaLibrary() {
    const { message, modal } = App.useApp();
    const [selected, setSelected] = useState(null);
    const [alt, setAlt] = useState('');
    const [usages, setUsages] = useState([]);
    const [saving, setSaving] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);

    const open = async (item) => {
        setSelected(item);
        setAlt(item.alt ?? '');
        setUsages([]);
        try {
            setUsages((await request(`/admin/api/media/${item.id}/usages`)).data);
        } catch (error) {
            message.error(error.message);
        }
    };

    const save = async () => {
        setSaving(true);
        try {
            const response = await request(`/admin/api/media/${selected.id}`, { method: 'PATCH', body: { alt } });
            setSelected(response.data);
            setReloadKey((k) => k + 1);
            message.success('Alt text saved');
        } catch (error) {
            message.error(error.message);
        } finally {
            setSaving(false);
        }
    };

    const remove = () =>
        modal.confirm({
            title: `Delete ${selected.original_name}?`,
            okText: 'Delete',
            okButtonProps: { danger: true },
            onOk: async () => {
                try {
                    await request(`/admin/api/media/${selected.id}`, { method: 'DELETE' });
                    message.success('Deleted');
                    setSelected(null);
                    setReloadKey((k) => k + 1);
                } catch (error) {
                    if (error.status === 409) {
                        modal.error({
                            title: 'This file is still in use',
                            content: <ul>{error.data.usages.map((u) => <li key={`${u.type}-${u.id}`}>{u.type.replace('_', ' ')}: {u.label}</li>)}</ul>,
                        });
                    } else {
                        message.error(error.message);
                    }
                }
            },
        });

    return (
        <>
            <MediaBrowser key={reloadKey} accept="any" onSelect={open} selectedId={selected?.id} />
            <Drawer title={selected?.original_name} open={Boolean(selected)} onClose={() => setSelected(null)} size={440}>
                {selected && (
                    <Flex vertical gap="large">
                        {selected.is_image && <img src={selected.thumb} alt={selected.alt || ''} className="w-full rounded-lg border border-slate-200" />}
                        <Descriptions column={1} size="small" items={[
                            { key: 'type', label: 'Type', children: selected.mime_type },
                            { key: 'size', label: 'Size', children: formatBytes(selected.size_bytes) },
                            ...(selected.width ? [{ key: 'dim', label: 'Dimensions', children: `${selected.width} × ${selected.height}px` }] : []),
                            { key: 'url', label: 'URL', children: <a href={selected.url} target="_blank" rel="noreferrer">Open original</a> },
                        ]} />
                        <Flex vertical gap="small">
                            <label className="text-sm font-medium">Alt text</label>
                            <Input.TextArea rows={2} value={alt} onChange={(e) => setAlt(e.target.value)} placeholder="Describe the image" />
                            <Button type="primary" loading={saving} onClick={save}>Save alt text</Button>
                        </Flex>
                        <List size="small" header={<strong>Used in</strong>} dataSource={usages}
                            locale={{ emptyText: 'Not used anywhere' }}
                            renderItem={(u) => <List.Item>{u.type.replace('_', ' ')}: {u.label}</List.Item>} />
                        <Button danger onClick={remove}>Delete file</Button>
                    </Flex>
                )}
            </Drawer>
        </>
    );
}
