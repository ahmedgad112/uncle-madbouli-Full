import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
export const link = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: link.url(options),
    method: 'get',
})

link.definition = {
    methods: ["get","head"],
    url: '/settings/google/link',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
link.url = (options?: RouteQueryOptions) => {
    return link.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
link.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: link.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
link.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: link.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
    const linkForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: link.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
 */
        linkForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: link.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Auth\GoogleAuthController::link
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:31
 * @route '/settings/google/link'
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
* @see \App\Http\Controllers\Auth\GoogleAuthController::unlink
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:50
 * @route '/settings/google'
 */
export const unlink = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: unlink.url(options),
    method: 'delete',
})

unlink.definition = {
    methods: ["delete"],
    url: '/settings/google',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::unlink
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:50
 * @route '/settings/google'
 */
unlink.url = (options?: RouteQueryOptions) => {
    return unlink.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\GoogleAuthController::unlink
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:50
 * @route '/settings/google'
 */
unlink.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: unlink.url(options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Auth\GoogleAuthController::unlink
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:50
 * @route '/settings/google'
 */
    const unlinkForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: unlink.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Auth\GoogleAuthController::unlink
 * @see app/Http/Controllers/Auth/GoogleAuthController.php:50
 * @route '/settings/google'
 */
        unlinkForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: unlink.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    unlink.form = unlinkForm
const google = {
    link: Object.assign(link, link),
unlink: Object.assign(unlink, unlink),
}

export default google