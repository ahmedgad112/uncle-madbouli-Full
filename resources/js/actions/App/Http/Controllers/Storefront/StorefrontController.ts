import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
export const home = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

home.definition = {
    methods: ["get","head"],
    url: '/',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
    const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: home.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
        homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: home.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::home
 * @see app/Http/Controllers/Storefront/StorefrontController.php:35
 * @route '/'
 */
        homeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: home.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    home.form = homeForm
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
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
export const show = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/products/{product}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
show.url = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { product: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { product: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    product: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        product: typeof args.product === 'object'
                ? args.product.id
                : args.product,
                }

    return show.definition.url
            .replace('{product}', parsedArgs.product.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
show.get = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
show.head = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
    const showForm = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
        showForm.get = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Storefront\StorefrontController::show
 * @see app/Http/Controllers/Storefront/StorefrontController.php:184
 * @route '/products/{product}'
 */
        showForm.head = (args: { product: number | { id: number } } | [product: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
const StorefrontController = { home, menu, branches, offers, about, contact, track, show }

export default StorefrontController