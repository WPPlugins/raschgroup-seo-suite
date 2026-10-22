import { useDispatch, useSelector } from 'react-redux';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { formActions } from '../store/form-slice';
import ChangeFrequency from './ChangeFrequency';
import Priority from './Priority';
import SitemapSource from './SitemapSource';

const $ = window.jQuery;

export default function Sitemap(props) {


    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}
    let settings = useSelector((state) => state.settings.settings) || {}
    let formInputs = useSelector((state) => state.form.inputs)

    let dispatch = useDispatch()

    const { variableValue, variableBoolean } = useVariable()

    let defaultPostTypes = variableValue(constants.post_types, {})
    let includedPostTypes = variableValue(option.rsosesu_inc_types, [])

    let postTypeItems = []
    Object.keys(defaultPostTypes).forEach((key) => {
        let item = defaultPostTypes[key]
        if (item === undefined || item === null) {
            return
        }
        let checked = $.inArray(item, includedPostTypes) !== -1

        postTypeItems.push(<PostTypeItem type={item} key={key} checked={checked} />)
    })


    let XSLTProcessor = variableValue(settings.XSLTProcessor)
    let htmlFormat = variableValue(option.rsosesu_html_format)

    let defaultCategories = variableValue(constants.categories, {})

    let excludedCategories = variableValue(option.rsosesu_ex_cats, [])
    let categoryItems = []

    Object.keys(defaultCategories).forEach((key) => {
        let item = defaultCategories[key]
        if (!item || typeof item !== 'object') {
            return
        }
        
        let checked = $.inArray(item.slug, excludedCategories) !== -1

        categoryItems.push(<CategoryItem category={item} checked={checked} key={key} />)

    })


    let excludedPosts = variableValue(option.rsosesu_ex_posts)

const {isMobile}=useIsMobile()

    return <div className="tab-pane fade show active" id="nav-sitemap" role="tabpanel" aria-labelledby="nav-sitemap-tab">
        <div className={`${isMobile ? 'container':'grid-container-3-col'}`}>

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Sitemap types</h5>
                    <p className="card-text">Choose the content types to include in your sitemap.</p>


                    <div className="flex-container mb-20 ">
                        {postTypeItems}
                    </div>


                </div>
            </div>

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Sitemap format</h5>
                    <p className="card-text">The default format is <strong>XML</strong>.</p>

                    {!XSLTProcessor &&
                        <p>To use HTML formatting for your sitemap, enable XSLTProcessor in your php.ini file.</p>
                    }

                    <div className="flex-container mb-20 ">

                        <div className="mb-10" >
                            <input type="checkbox" id="sitemap_format" name="rsosesu_html_format" defaultChecked={variableBoolean(htmlFormat)}
                                onChange={(event) => {
                                    let target = $(event.target)
                                    let name = target.attr('name')
                                    let checked = target.is(':checked') ? 1 : null
                                    dispatch(formActions.setInput({
                                        key: name,
                                        value: checked
                                    }))

                                }} />
                            <label htmlFor="sitemap_format">
                                HTML
                            </label>
                        </div>


                    </div>


                </div>
            </div>

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Exclude categories</h5>
                    <p className="card-text">Choose the categories to exclude from the sitemap.</p>


                    <div className="flex-container mb-20 ">

                        {categoryItems}

                    </div>

                </div>
            </div>




        </div>

        <div className={`${isMobile ? 'container':'grid-container-3-col'}`} >
            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Exclude posts</h5>
                    <p className="card-text">Enter post IDs separated by commas.</p>

                    <div className="flex-container mb-20 ">

                        <input type="text" id="rsosesu_ex_posts" name="rsosesu_ex_posts" defaultValue={excludedPosts}

                            onInput={(event) => {
                                let target = $(event.target)
                                let name = target.attr('name')

                                setTimeout(() => {
                                    dispatch(formActions.setInput({
                                        key: name,
                                        value: target.val()
                                    }))
                                }, 1000)

                            }}
                        />
                        <label htmlFor="rsosesu_ex_posts">
                            POSTS
                        </label>

                    </div>


                </div>
            </div>

            <Priority />
            <ChangeFrequency />

        </div>
        <div className={`${isMobile ? 'container':'grid-container-3-col'}`} >

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">URLs per Sitemap Page</h5>
                    <p className="card-text">Set the maximum number of URLs per sitemap page.</p>
                    <p className="card-text">The default is <strong>1000</strong>.</p>

                    <div className="flex-container mb-20 ">

                        <input type="number" id="rsosesu_sitemap_url_per_page" name="rsosesu_sitemap_url_per_page" min='0' defaultValue={variableValue(option.rsosesu_sitemap_url_per_page)}

                            onInput={(event) => {
                                let target = $(event.target)
                                let name = target.attr('name')

                                setTimeout(() => {
                                    dispatch(formActions.setInput({
                                        key: name,
                                        value: target.val()
                                    }))
                                }, 1000)

                            }}

                        />
                        <label htmlFor="rsosesu_sitemap_url_per_page">
                            Urls
                        </label>

                    </div>


                </div>
            </div>
            <SitemapSource/>

        </div>

    </div>

}

const PostTypeItem = (props) => {
    const { type, checked } = props
    const safeType = String(type ?? '')

    let dispatch = useDispatch()

    return <div className="mb-10" >
        <input type="checkbox" id={`sitemap_type_${safeType}`} name="rsosesu_inc_types" value={safeType} defaultChecked={checked} onChange={(event) => {
            let target = $(event.target)
            let name = target.attr('name')
            if (!target.is(':checked')) {
                dispatch(formActions.setInput({
                    key: name,
                    value: safeType,
                    type: 'array',
                    event: 'remove'

                }))
            }
            else {
                dispatch(formActions.setInput({
                    key: name,
                    value: safeType,
                    type: 'array'

                }))
            }


        }} />
        <label htmlFor={`sitemap_type_${safeType}`} >
            {safeType.toUpperCase()}
        </label>


    </div>

}

const CategoryItem = (props) => {
    const { category, checked } = props
    const safeCategory = category && typeof category === 'object' ? category : {}
    let slug = String(safeCategory.slug ?? '')
    let name = String(safeCategory.name ?? '')
    let dispatch = useDispatch()
    return <div className="mb-10" >
        <input type="checkbox" id={`sitemap_category_${slug}`} name="rsosesu_ex_cats" value={slug} defaultChecked={checked} onChange={(event) => {
            let target = $(event.target)
            let name = target.attr('name')
            if (!target.is(':checked')) {
                dispatch(formActions.setInput({
                    key: name,
                    value: slug,
                    type: 'array',
                    event: 'remove'

                }))
            }
            else {
                
                dispatch(formActions.setInput({
                    key: name,
                    value: slug,
                    type: 'array'

                }))
            }


        }} />
        <label htmlFor={`sitemap_category_${slug}`}>
            {name.toUpperCase()}
        </label>
    </div>

}

