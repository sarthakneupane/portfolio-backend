import { Select } from 'antd';
import { useState } from 'react';

/** List-of-strings field (highlights, tech, skills, marquee items) posted as name[]. */
export default function TagsInput({ name, value = [], placeholder = 'Type and press Enter' }) {
    const [tags, setTags] = useState(value);

    return (
        <>
            <Select mode="tags" value={tags} onChange={setTags} tokenSeparators={[',']} placeholder={placeholder}
                open={false} suffixIcon={null} style={{ width: '100%' }} />
            {tags.length > 0
                ? tags.map((tag, index) => <input key={`${index}-${tag}`} type="hidden" name={`${name}[]`} value={tag} />)
                : <input type="hidden" name={name} value="" />}
        </>
    );
}
