import { FileOutlined, UploadOutlined } from '@ant-design/icons';
import { App, Button, Empty, Flex, Input, Pagination, Spin, Upload } from 'antd';
import { useCallback, useEffect, useState } from 'react';
import { request } from '../api';
import { compressImage } from '../lib/compressImage';
import { formatBytes } from '../lib/compressPlan';

/** Searchable grid of the media library with an upload button. */
export default function MediaBrowser({ accept = 'image', onSelect, selectedId = null, selectedIds = [], onUploaded }) {
    const { message } = App.useApp();
    const [items, setItems] = useState([]);
    const [meta, setMeta] = useState({ current_page: 1, total: 0, per_page: 24 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [loading, setLoading] = useState(false);

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const query = new URLSearchParams({ page, search, ...(accept === 'image' ? { type: 'image' } : {}) });
            const response = await request(`/admin/api/media?${query}`);
            setItems(response.data);
            setMeta(response.meta);
        } catch (error) {
            message.error(error.message);
        } finally {
            setLoading(false);
        }
    }, [page, search, accept, message]);

    useEffect(() => {
        load();
    }, [load]);

    const upload = async ({ file, onSuccess, onError }) => {
        const key = file.uid ?? file.name;
        message.open({ key, type: 'loading', content: `Compressing ${file.name}…`, duration: 0 });
        const result = await compressImage(file);
        message.open({ key, type: 'loading', content: `Uploading ${result.file.name}…`, duration: 0 });

        const form = new FormData();
        form.append('files[]', result.file);
        try {
            const response = await request('/admin/api/media', { method: 'POST', body: form });
            onSuccess(response);
            message.open({
                key,
                type: 'success',
                content: result.compressed
                    ? `${file.name}: ${formatBytes(result.originalSize)} → ${formatBytes(result.newSize)}`
                    : `${file.name} uploaded`,
            });
            onUploaded?.(response.data);
            page === 1 ? load() : setPage(1);
        } catch (error) {
            onError(error);
            message.open({ key, type: 'error', content: error.message });
        }
    };

    return (
        <Flex vertical gap="middle">
            <Flex gap="small" wrap>
                <Input.Search allowClear placeholder="Search by name or alt text" style={{ maxWidth: 320 }}
                    onSearch={(value) => { setPage(1); setSearch(value); }} />
                <Upload customRequest={upload} showUploadList={false} multiple accept={accept === 'image' ? 'image/*' : undefined}>
                    <Button icon={<UploadOutlined />}>Upload</Button>
                </Upload>
            </Flex>
            <Spin spinning={loading}>
                {items.length === 0 ? (
                    <Empty description="No media yet" />
                ) : (
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(128px, 1fr))', gap: 12 }}>
                        {items.map((item) => (
                            <button key={item.id} type="button" onClick={() => onSelect(item)}
                                className={`overflow-hidden rounded-lg border bg-white text-left transition hover:shadow ${selectedId === item.id || selectedIds.includes(item.id) ? 'border-blue-500 ring-2 ring-blue-500' : 'border-slate-200'}`}>
                                {item.thumb ? (
                                    <img src={item.thumb} alt={item.alt || ''} loading="lazy" className="aspect-square w-full object-cover" />
                                ) : (
                                    <div className="flex aspect-square w-full items-center justify-center bg-slate-100 text-2xl text-slate-400"><FileOutlined /></div>
                                )}
                                <div className="truncate px-2 py-1 text-xs text-slate-600">{item.original_name}</div>
                            </button>
                        ))}
                    </div>
                )}
            </Spin>
            <Pagination size="small" align="end" current={meta.current_page} total={meta.total} pageSize={meta.per_page} onChange={setPage} hideOnSinglePage />
        </Flex>
    );
}
