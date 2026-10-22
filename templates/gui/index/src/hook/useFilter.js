import { useCallback } from "react";
import { useDispatch, useSelector } from "react-redux";
import { filterActions } from "../store/filter-slice";
import { initActions } from "../store/init-slice";

const chunk = (array, chunkSize) => {
    const chunks = []
    for (let index = 0; index < array.length; index += chunkSize) {
        chunks.push(array.slice(index, index + chunkSize))
    }
    return chunks
}

export default function useFilter() {
    const dispatch = useDispatch()
    const filter = useSelector((state) => state.filter.filter)
    const faqs = useSelector((state) => state.init.faqs)

    const doFilter = useCallback(() => {
        let filteredFAQs = Array.isArray(faqs) ? faqs : Object.values(faqs || {})

        Object.entries(filter || {}).forEach(([key, filterValue]) => {
            switch (key) {
                case 'type':
                    if (filterValue) {
                        filteredFAQs = filteredFAQs.filter((item) => item.type === filterValue)
                    }
                    break
                case 'search':
                    if (filterValue) {
                        const search = String(filterValue).toLowerCase()
                        filteredFAQs = filteredFAQs.filter((item) => [item.q, item.a, item.type, item.link]
                            .some((value) => String(value || '').toLowerCase().includes(search)))
                    }
                    break
                case 'pagination':
                    if (filterValue) {
                        const pages = chunk(filteredFAQs, Number.parseInt(filterValue, 10))
                        dispatch(filterActions.setPagination(pages))
                        filteredFAQs = pages[0] || []
                    } else {
                        dispatch(filterActions.setPagination(null))
                    }
                    break
                default:
                    break
            }
        })

        dispatch(initActions.setInit({
            keys: [{ key: 'filteredFAQs', value: filteredFAQs }]
        }))
    }, [dispatch, faqs, filter])

    const resort = useCallback((obj, type = 'ASC', field = 'count_image') => {
        const values = Object.values(obj || {})
        switch (type) {
            case 'ASC':
                return values.sort((a, b) => a[field] - b[field])
            case 'DESC':
                return values.sort((a, b) => b[field] - a[field])
            default:
                return values
        }
    }, [])

    const filterByType = useCallback(
        (items, type) => (Array.isArray(items) ? items : []).filter((item) => item.type === type),
        []
    )

    return { doFilter, resort, filterByType }
}
