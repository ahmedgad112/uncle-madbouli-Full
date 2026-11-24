import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/customer/auth/google',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
    const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: redirect.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
        redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: redirect.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::redirect
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:22
 * @route '/customer/auth/google'
 */
        redirectForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: redirect.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    redirect.form = redirectForm
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/customer/auth/google/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
    const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: callback.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
        callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: callback.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::callback
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:83
 * @route '/customer/auth/google/callback'
 */
        callbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: callback.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    callback.form = callbackForm
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
export const link = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: link.url(options),
    method: 'get',
})

link.definition = {
    methods: ["get","head"],
    url: '/customer/auth/google/link',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
link.url = (options?: RouteQueryOptions) => {
    return link.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
link.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: link.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
link.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: link.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
    const linkForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: link.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
        linkForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: link.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::link
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:29
 * @route '/customer/auth/google/link'
 */
        linkForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: link.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    link.form = linkForm
/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::unlink
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:48
 * @route '/customer/auth/google/unlink'
 */
export const unlink = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unlink.url(options),
    method: 'post',
})

unlink.definition = {
    methods: ["post"],
    url: '/customer/auth/google/unlink',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::unlink
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:48
 * @route '/customer/auth/google/unlink'
 */
unlink.url = (options?: RouteQueryOptions) => {
    return unlink.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\GoogleAuthController::unlink
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:48
 * @route '/customer/auth/google/unlink'
 */
unlink.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: unlink.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::unlink
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:48
 * @route '/customer/auth/google/unlink'
 */
    const unlinkForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: unlink.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Customer\GoogleAuthController::unlink
 * @see app/Http/Controllers/Customer/GoogleAuthController.php:48
 * @route '/customer/auth/google/unlink'
 */
        unlinkForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: unlink.url(options),
            method: 'post',
        })
    
    unlink.form = unlinkForm
const GoogleAuthController = { redirect, callback, link, unlink }

export default GoogleAuthController