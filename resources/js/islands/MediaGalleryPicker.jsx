import { CloseOutlined, PlusOutlined } from '@ant-design/icons';
import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { arrayMove, rectSortingStrategy, SortableContext, sortableKeyboardCoordinates, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { App, Button, Empty, Modal } from 'antd';
import { useState } from 'react';
import MediaBrowser from './MediaBrowser';

function Tile({ item, onRemove }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: item.id });

    return (
        <div ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition, opacity: isDragging ? 0.6 : 1 }}
            className="relative aspect-square overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
            <button type="button" aria-label={`Drag ${item.original_name} to reorder`} className="absolute inset-0 cursor-grab touch-none" {...attributes} {...listeners}>
                <img src={item.thumb ?? item.url} alt={item.alt || ''} className="h-full w-full object-cover" />
            </button>
            <button type="button" aria-label={`Remove ${item.original_name}`} onClick={() => onRemove(item.id)}
                className="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-xs text-white hover:bg-black">
                <CloseOutlined />
            </button>
        </div>
    );
}

/** Several images in a chosen order. Writes a JSON id list into a hidden input named `name`. */
export default function MediaGalleryPicker({ name, items: initialItems = [], max = 40 }) {
    const { message } = App.useApp();
    const [items, setItems] = useState(initialItems);
    const [open, setOpen] = useState(false);
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const add = (incoming) => {
        setItems((current) => {
            const known = new Set(current.map((i) => i.id));
            const fresh = incoming.filter((i) => i.is_image && !known.has(i.id));
            const room = max - current.length;
            if (fresh.length > room) {
                message.warning(`A gallery can hold at most ${max} images.`);
            }

            return [...current, ...fresh.slice(0, Math.max(room, 0))];
        });
    };

    const remove = (id) => setItems((current) => current.filter((i) => i.id !== id));
    const toggle = (item) => (items.some((i) => i.id === item.id) ? remove(item.id) : add([item]));

    const onDragEnd = ({ active, over }) => {
        if (!over || active.id === over.id) return;
        setItems((current) => arrayMove(current, current.findIndex((i) => i.id === active.id), current.findIndex((i) => i.id === over.id)));
    };

    return (
        <div className="space-y-3">
            <input type="hidden" name={name} value={JSON.stringify(items.map((i) => i.id))} />
            {items.length === 0 ? (
                <Empty image={Empty.PRESENTED_IMAGE_SIMPLE} description="No gallery images yet" />
            ) : (
                <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
                    <SortableContext items={items.map((i) => i.id)} strategy={rectSortingStrategy}>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(112px, 1fr))', gap: 12 }}>
                            {items.map((item) => <Tile key={item.id} item={item} onRemove={remove} />)}
                        </div>
                    </SortableContext>
                </DndContext>
            )}
            <div className="flex items-center gap-3">
                <Button icon={<PlusOutlined />} onClick={() => setOpen(true)}>Add images</Button>
                <span className="text-xs text-slate-500">{items.length} / {max}</span>
            </div>
            <Modal title="Choose gallery images" open={open} onCancel={() => setOpen(false)} width={960} destroyOnHidden
                footer={<Button type="primary" onClick={() => setOpen(false)}>Done ({items.length})</Button>}>
                <MediaBrowser accept="image" selectedIds={items.map((i) => i.id)} onSelect={toggle} onUploaded={add} />
            </Modal>
        </div>
    );
}
