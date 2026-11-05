import { DeleteOutlined, EditOutlined, HolderOutlined } from '@ant-design/icons';
import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { App, Button, Empty } from 'antd';
import { useState } from 'react';
import { request } from '../api';

function Row({ item, onDelete }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: item.id });

    return (
        <div ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition, opacity: isDragging ? 0.6 : 1 }}
            className="flex items-center gap-3 border-b border-slate-100 bg-white px-4 py-3 last:border-0">
            <button type="button" aria-label="Drag to reorder" className="cursor-grab touch-none text-slate-400 hover:text-slate-600" {...attributes} {...listeners}>
                <HolderOutlined />
            </button>
            <div className="min-w-0 flex-1">
                <a href={item.editUrl} className="font-medium text-slate-900 hover:text-blue-600">{item.label}</a>
                {item.sublabel && <div className="truncate text-xs text-slate-500">{item.sublabel}</div>}
            </div>
            <Button size="small" icon={<EditOutlined />} href={item.editUrl}>Edit</Button>
            <Button size="small" danger icon={<DeleteOutlined />} aria-label={`Delete ${item.label}`} onClick={() => onDelete(item)} />
        </div>
    );
}

/** Drag-to-reorder list; order is saved to /admin/api/reorder immediately. */
export default function SortableList({ resource, items: initialItems, emptyText = 'Nothing here yet.' }) {
    const { message, modal } = App.useApp();
    const [items, setItems] = useState(initialItems);
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const onDragEnd = async ({ active, over }) => {
        if (!over || active.id === over.id) return;
        const previous = items;
        const next = arrayMove(items, items.findIndex((i) => i.id === active.id), items.findIndex((i) => i.id === over.id));
        setItems(next);
        try {
            await request('/admin/api/reorder', { method: 'POST', body: { resource, ids: next.map((i) => i.id) } });
            message.success('Order saved');
        } catch (error) {
            setItems(previous);
            message.error(error.message);
        }
    };

    const onDelete = (item) =>
        modal.confirm({
            title: `Delete “${item.label}”?`,
            content: 'This cannot be undone.',
            okText: 'Delete',
            okButtonProps: { danger: true },
            onOk: async () => {
                try {
                    await request(item.deleteUrl, { method: 'DELETE' });
                    setItems((current) => current.filter((i) => i.id !== item.id));
                    message.success('Deleted');
                } catch (error) {
                    message.error(error.message);
                }
            },
        });

    if (items.length === 0) return <Empty description={emptyText} />;

    return (
        <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
            <SortableContext items={items.map((i) => i.id)} strategy={verticalListSortingStrategy}>
                <div className="overflow-hidden rounded-xl border border-slate-200">
                    {items.map((item) => <Row key={item.id} item={item} onDelete={onDelete} />)}
                </div>
            </SortableContext>
        </DndContext>
    );
}
