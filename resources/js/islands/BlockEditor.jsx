import { DeleteOutlined, HolderOutlined, PlusOutlined } from '@ant-design/icons';
import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Button, Card, Dropdown, Empty, Flex, Input, Select, Typography } from 'antd';
import { useMemo, useState } from 'react';
import MediaPicker from './MediaPicker';

const TYPES = { heading: 'Heading', paragraph: 'Paragraph', image: 'Image', quote: 'Quote', route: 'Route', tips: 'Tips' };
const BLANK = {
    heading: { text: '' },
    paragraph: { text: '' },
    image: { media_id: null, caption: '' },
    quote: { text: '' },
    route: { title: '', stages: [{ label: '', detail: '' }] },
    tips: { title: '', items: [] },
};

let sequence = 0;
const key = () => `block-${++sequence}`;

function Err({ message }) {
    return message ? <Typography.Text type="danger" style={{ fontSize: 12 }}>{message}</Typography.Text> : null;
}

function Fields({ block, onChange, error, previews, onMedia }) {
    switch (block.type) {
        case 'heading':
            return (
                <Flex vertical gap={6}>
                    <Input value={block.text} placeholder="Heading text" status={error('text') && 'error'} onChange={(e) => onChange({ text: e.target.value })} />
                    <Err message={error('text')} />
                    <Input value={block.id ?? ''} placeholder="Anchor id (optional, generated from the text)" onChange={(e) => onChange({ id: e.target.value })} />
                </Flex>
            );
        case 'paragraph':
        case 'quote':
            return (
                <Flex vertical gap={6}>
                    <Input.TextArea autoSize={{ minRows: 3 }} value={block.text} status={error('text') && 'error'}
                        placeholder={block.type === 'quote' ? 'Quote' : 'Paragraph'} onChange={(e) => onChange({ text: e.target.value })} />
                    <Err message={error('text')} />
                </Flex>
            );
        case 'image':
            return (
                <Flex vertical gap={6}>
                    <MediaPicker value={block.media_id} preview={previews[block.media_id] ?? null} onChange={onMedia} />
                    <Err message={error('media_id')} />
                    <Input value={block.caption ?? ''} placeholder="Caption (optional)" onChange={(e) => onChange({ caption: e.target.value })} />
                </Flex>
            );
        case 'route':
            return (
                <Flex vertical gap={8}>
                    <Input value={block.title} placeholder="Route title" status={error('title') && 'error'} onChange={(e) => onChange({ title: e.target.value })} />
                    <Err message={error('title') || error('stages')} />
                    {block.stages.map((stage, i) => (
                        <Flex key={i} gap={8} align="start">
                            <Input style={{ width: '35%' }} value={stage.label} placeholder="Stage (e.g. Kathmandu → Syabrubesi)"
                                onChange={(e) => onChange({ stages: block.stages.map((s, j) => (j === i ? { ...s, label: e.target.value } : s)) })} />
                            <Input.TextArea autoSize value={stage.detail} placeholder="Detail"
                                onChange={(e) => onChange({ stages: block.stages.map((s, j) => (j === i ? { ...s, detail: e.target.value } : s)) })} />
                            <Button icon={<DeleteOutlined />} aria-label="Remove stage" disabled={block.stages.length === 1}
                                onClick={() => onChange({ stages: block.stages.filter((_, j) => j !== i) })} />
                        </Flex>
                    ))}
                    <Button type="dashed" icon={<PlusOutlined />} onClick={() => onChange({ stages: [...block.stages, { label: '', detail: '' }] })}>Add stage</Button>
                </Flex>
            );
        case 'tips':
            return (
                <Flex vertical gap={6}>
                    <Input value={block.title} placeholder="Tips title" status={error('title') && 'error'} onChange={(e) => onChange({ title: e.target.value })} />
                    <Select mode="tags" value={block.items} open={false} suffixIcon={null} placeholder="Type a tip and press Enter"
                        onChange={(items) => onChange({ items })} />
                    <Err message={error('title') || error('items')} />
                </Flex>
            );
        default:
            return null;
    }
}

function SortableBlock({ block, index, errors, previews, onChange, onRemove, onMedia }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: block._key });
    const error = (field) => errors[`blocks.${index}.${field}`]?.[0];

    return (
        <div ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition, opacity: isDragging ? 0.6 : 1 }}>
            <Card size="small"
                title={<Flex gap={8} align="center"><span className="cursor-grab touch-none text-slate-400" {...attributes} {...listeners}><HolderOutlined /></span>{TYPES[block.type] ?? block.type}</Flex>}
                extra={<Button type="text" danger icon={<DeleteOutlined />} aria-label="Remove block" onClick={onRemove} />}>
                <Err message={error('type')} />
                <Fields block={block} onChange={onChange} error={error} previews={previews} onMedia={onMedia} />
            </Card>
        </div>
    );
}

/** Ordered article blocks, serialized into one hidden JSON input for the Blade form. */
export default function BlockEditor({ name = 'blocks', value = [], previews: initialPreviews = {}, errors = {} }) {
    const [blocks, setBlocks] = useState(() => value.map((block) => ({ ...block, _key: key() })));
    const [previews, setPreviews] = useState(initialPreviews);
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const serialized = useMemo(() => JSON.stringify(blocks.map(({ _key, ...block }) => block)), [blocks]);
    const update = (blockKey, patch) => setBlocks((current) => current.map((b) => (b._key === blockKey ? { ...b, ...patch } : b)));

    const onDragEnd = ({ active, over }) => {
        if (!over || active.id === over.id) return;
        setBlocks((current) => arrayMove(current, current.findIndex((b) => b._key === active.id), current.findIndex((b) => b._key === over.id)));
    };

    return (
        <div>
            <input type="hidden" name={name} value={serialized} />
            {blocks.length === 0 && <Empty description="No content blocks yet" />}
            <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
                <SortableContext items={blocks.map((b) => b._key)} strategy={verticalListSortingStrategy}>
                    <Flex vertical gap="middle">
                        {blocks.map((block, index) => (
                            <SortableBlock key={block._key} block={block} index={index} errors={errors} previews={previews}
                                onChange={(patch) => update(block._key, patch)}
                                onRemove={() => setBlocks((current) => current.filter((b) => b._key !== block._key))}
                                onMedia={(id, media) => {
                                    if (media) setPreviews((p) => ({ ...p, [id]: media }));
                                    update(block._key, { media_id: id });
                                }} />
                        ))}
                    </Flex>
                </SortableContext>
            </DndContext>
            <Dropdown menu={{ items: Object.entries(TYPES).map(([type, label]) => ({ key: type, label })),
                onClick: ({ key: type }) => setBlocks((current) => [...current, { type, ...structuredClone(BLANK[type]), _key: key() }]) }}>
                <Button icon={<PlusOutlined />} style={{ marginTop: 16 }}>Add block</Button>
            </Dropdown>
        </div>
    );
}
