import { DeleteOutlined, FileOutlined, PictureOutlined } from '@ant-design/icons';
import { Button, Flex, Modal } from 'antd';
import { useState } from 'react';
import MediaBrowser from './MediaBrowser';

/**
 * Pick one item from the media library. As a form island it writes the id into a
 * hidden input named `name`; inside other islands pass `onChange` instead.
 */
export default function MediaPicker({ name, value = null, preview = null, accept = 'image', onChange }) {
    const [id, setId] = useState(value);
    const [media, setMedia] = useState(preview);
    const [open, setOpen] = useState(false);

    const choose = (item) => {
        setId(item.id);
        setMedia(item);
        setOpen(false);
        onChange?.(item.id, item);
    };

    const clear = () => {
        setId(null);
        setMedia(null);
        onChange?.(null, null);
    };

    return (
        <div>
            {name && <input type="hidden" name={name} value={id ?? ''} />}
            <Flex gap="middle" align="center" wrap>
                {id ? (
                    <>
                        {media?.thumb ? (
                            <img src={media.thumb} alt={media.alt || ''} className="h-20 w-20 rounded-lg border border-slate-200 object-cover" />
                        ) : (
                            <div className="flex h-20 w-20 items-center justify-center rounded-lg bg-slate-100 text-xl text-slate-400"><FileOutlined /></div>
                        )}
                        <span className="max-w-48 truncate text-sm text-slate-600">{media?.original_name ?? `Media #${id}`}</span>
                        <Button onClick={() => setOpen(true)}>Change</Button>
                        <Button danger icon={<DeleteOutlined />} onClick={clear}>Remove</Button>
                    </>
                ) : (
                    <Button icon={<PictureOutlined />} onClick={() => setOpen(true)}>Choose from library</Button>
                )}
            </Flex>
            <Modal title="Media library" open={open} onCancel={() => setOpen(false)} footer={null} width={960} destroyOnHidden>
                <MediaBrowser accept={accept} onSelect={choose} selectedId={id} />
            </Modal>
        </div>
    );
}
