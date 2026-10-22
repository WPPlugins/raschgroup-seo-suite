import { useMemo } from "react";
import { useSelector } from "react-redux";
import FaqItem from "./FaqItem";

const topicLabel = topic => String(topic || '')
    .replace(/[_-]+/g, ' ')
    .replace(/\b\p{L}/gu, letter => letter.toLocaleUpperCase())

export default function DesktopComponent() {
    const filteredFAQs = useSelector((state) => state.init.filteredFAQs)
    const groups = useMemo(() => {
        const items = Array.isArray(filteredFAQs) ? filteredFAQs : []
        return items.reduce((result, item) => {
            const type = String(item?.type || '').trim()
            if (!type) return result
            result[type] = [...(result[type] || []), item]
            return result
        }, {})
    }, [filteredFAQs])

    return <div className="grid-container-4-col">
        {Object.entries(groups).map(([type, items]) => <div key={type}>
            <strong>{topicLabel(type)}</strong>
            {items.map((faq, index) => <FaqItem key={`${type}-${index}`} faq={faq} />)}
        </div>)}
    </div>
}
