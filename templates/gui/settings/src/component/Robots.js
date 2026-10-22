import { useState } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import useFetch from '../hook/useFetch';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { formActions } from '../store/form-slice';


const $ = window.jQuery;

export default function Robots(props) {

    let option = useSelector((state) => state.option.option)

    let settings = useSelector((state) => state.settings.settings)


    let dispatch = useDispatch()

    const { variableValue, variableBoolean } = useVariable()

    let isBlogPublic = variableValue(settings.blog_public)
    let urlBlogPublic = variableValue(settings.url_blog_public)
    let rsosesu_virtual_robots = variableValue(option.rsosesu_virtual_robots)
    let rsosesu_sitemap_in_robots = variableValue(option.rsosesu_sitemap_in_robots)
    let robots_text_url = variableValue(settings.robots_text_url)
    let rsosesu_robots_additional_content = variableValue(option.rsosesu_robots_additional_content)

    const [loader, setLoader] = useState(false)

    const { fetchData } = useFetch()

    let rsoRest = useSelector((state) => state.metaData.rsoRest)
    let token = useSelector((state) => state.metaData.token)

    const { isMobile } = useIsMobile()

    return <div className="tab-pane fade" id="nav-robots" role="tabpanel" aria-labelledby="nav-robots-tab">

        <div className={`${isMobile ? 'container' : 'grid-container-3-col'}`}>


            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Sitemap in robots.txt</h5>
                    <p className="card-text">Enabled by default.</p>

                    {!isBlogPublic &&

                        <p>Make your site visible to search engines in the <a href={urlBlogPublic} target="_blank" className="index-links">Reading settings</a>
                        </p>
                    }
                    <div className="mb-10" >
                        <input type="checkbox" id="rsosesu_virtual_robots" name="rsosesu_virtual_robots" defaultChecked={variableBoolean(rsosesu_virtual_robots)}

                            onChange={(event) => {
                                let target = $(event.target)
                                let name = target.attr('name')
                                let checked = target.is(':checked') ? 1 : null
                                dispatch(formActions.setInput({
                                    key: name,
                                    value: checked
                                }))

                            }}


                        />
                        <label htmlFor="rsosesu_virtual_robots">
                            Add virtual robots.txt
                        </label>
                    </div>


                    <div className="mb-10" >
                        <input type="checkbox" id="rsosesu_sitemap_in_robots" name="rsosesu_sitemap_in_robots" defaultChecked={variableBoolean(rsosesu_sitemap_in_robots)}

                            onChange={(event) => {
                                let target = $(event.target)
                                let name = target.attr('name')
                                let checked = target.is(':checked') ? 1 : null
                                dispatch(formActions.setInput({
                                    key: name,
                                    value: checked
                                }))

                            }}

                        />
                        <label htmlFor="rsosesu_sitemap_in_robots">
                            Add the sitemap URL to the virtual robots.txt file
                        </label>
                    </div>

                    <div>

                        <a className="btn btn-secondary bgnt" href={robots_text_url} target="_blank">Robots.txt</a>

                    </div>
                    <div>

                        <label htmlFor="rsosesu_robots_additional_content">Additional content for the virtual robots.txt file</label>
                        <textarea name="rsosesu_robots_additional_content" id="rsosesu_robots_additional_content"

                            style={{ width: '100%', height: 200, overflow: 'auto' }} defaultValue={rsosesu_robots_additional_content}

                            onInput={(event) => {
                                let target = $(event.target)
                                let name = target.attr('name')

                                dispatch(formActions.setInput({
                                    key: name,
                                    value: target.val()
                                }))
                            }}


                        />
                    </div>

                </div>
            </div>


            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Disable Other Sitemaps and robots.txt Files</h5>
                    <p className="card-text">Disable sitemaps and robots.txt files generated by other plugins.</p>

                    <div className="flex-container mb-20 ">

                        <div>
                            <button type="button" id="rsosesu_disable_wp_sitemap" name="rsosesu_disable_wp_sitemap" className="btn btn-secondary" onClick={() => {

                                setLoader(true)
                                fetchData(rsoRest + 'event?event=' + ['deactivate-sitemaps'], {
                                    method: 'POST', headers: {
                                        'X-WP-Nonce': token
                                    }
                                }, (response) => {

                                    setLoader(false)
                                })



                            }} >
                                {loader &&

                                    <div className="spinner-grow spinner-grow-sm" role="status">
                                    </div>
                                }
                                Deactivate
                            </button>


                        </div>


                    </div>


                </div>
            </div>


        </div>

    </div>
}
