import useVariable from "../hook/useVariable";

export default function LinkItem(props) {
    const { link, style, className } = props
    const safeLink = link && typeof link === 'object' && !Array.isArray(link) ? link : {}
    const { variableValue } = useVariable()

    let sitemap_path = variableValue(safeLink.sitemap_path)
    let sitemap_name = variableValue(safeLink.sitemap_name)
    let sitemap_suffix = variableValue(safeLink.sitemap_suffix)

    let title = String((sitemap_suffix ? sitemap_name + ' ' + sitemap_suffix : sitemap_name) ?? '')

    return <a style={style} href={sitemap_path} target="_blank" rel="noreferrer" className={`btn btn-secondary ${className ? className : ''}`} >{`Open ${title.toUpperCase()}.xml`}</a>
}
