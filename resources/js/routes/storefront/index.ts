import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import products from './products'
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
export const menu = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: menu.url(options),
    method: 'get',
})

menu.definition = {
    methods: ["get","head"],
    url: '/menu',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
menu.url = (options?: RouteQueryOptions) => {
    return menu.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
menu.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: menu.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
menu.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: menu.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
    const menuForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: menu.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
        menuForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: menu.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::menu
 * @see app/Http/Controllers/Storefront/StorefrontController.php:114
 * @route '/menu'
 */
        menuForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: menu.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    menu.form = menuForm
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
export const branches = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: branches.url(options),
    method: 'get',
})

branches.definition = {
    methods: ["get","head"],
    url: '/branches',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
branches.url = (options?: RouteQueryOptions) => {
    return branches.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
branches.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: branches.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
branches.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: branches.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
    const branchesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: branches.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
        branchesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: branches.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::branches
 * @see app/Http/Controllers/Storefront/StorefrontController.php:158
 * @route '/branches'
 */
        branchesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: branches.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    branches.form = branchesForm
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
export const offers = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: offers.url(options),
    method: 'get',
})

offers.definition = {
    methods: ["get","head"],
    url: '/offers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
offers.url = (options?: RouteQueryOptions) => {
    return offers.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
offers.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: offers.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
offers.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: offers.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
    const offersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: offers.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
        offersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: offers.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::offers
 * @see app/Http/Controllers/Storefront/StorefrontController.php:165
 * @route '/offers'
 */
        offersForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: offers.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    offers.form = offersForm
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
export const about = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: about.url(options),
    method: 'get',
})

about.definition = {
    methods: ["get","head"],
    url: '/about',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
about.url = (options?: RouteQueryOptions) => {
    return about.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
about.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: about.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
about.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: about.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
    const aboutForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: about.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
        aboutForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: about.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::about
 * @see app/Http/Controllers/Storefront/StorefrontController.php:92
 * @route '/about'
 */
        aboutForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: about.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    about.form = aboutForm
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
export const contact = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: contact.url(options),
    method: 'get',
})

contact.definition = {
    methods: ["get","head"],
    url: '/contact',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
contact.url = (options?: RouteQueryOptions) => {
    return contact.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
contact.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: contact.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
contact.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: contact.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
    const contactForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: contact.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
        contactForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: contact.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::contact
 * @see app/Http/Controllers/Storefront/StorefrontController.php:97
 * @route '/contact'
 */
        contactForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: contact.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    contact.form = contactForm
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
export const track = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: track.url(options),
    method: 'get',
})

track.definition = {
    methods: ["get","head"],
    url: '/track',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
track.url = (options?: RouteQueryOptions) => {
    return track.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
track.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: track.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
track.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: track.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
    const trackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: track.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
        trackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: track.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::track
 * @see app/Http/Controllers/Storefront/StorefrontController.php:102
 * @route '/track'
 */
        trackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: track.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    track.form = trackForm
const storefront = {
    menu: Object.assign(menu, menu),
branches: Object.assign(branches, branches),
offers: Object.assign(offers, offers),
about: Object.assign(about, about),
contact: Object.assign(contact, contact),
track: Object.assign(track, track),
products: Object.assign(products, products),
}

export default storefront