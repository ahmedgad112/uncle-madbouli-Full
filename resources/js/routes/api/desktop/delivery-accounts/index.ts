import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/desktop/delivery-accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::index
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:17
 * @route '/api/desktop/delivery-accounts'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::link
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:39
 * @route '/api/desktop/delivery-accounts/{userId}/link'
 */
export const link = (args: { userId: string | number } | [userId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: link.url(args, options),
    method: 'put',
})

link.definition = {
    methods: ["put"],
    url: '/api/desktop/delivery-accounts/{userId}/link',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::link
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:39
 * @route '/api/desktop/delivery-accounts/{userId}/link'
 */
link.url = (args: { userId: string | number } | [userId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { userId: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    userId: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        userId: args.userId,
                }

    return link.definition.url
            .replace('{userId}', parsedArgs.userId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::link
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:39
 * @route '/api/desktop/delivery-accounts/{userId}/link'
 */
link.put = (args: { userId: string | number } | [userId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: link.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::link
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:39
 * @route '/api/desktop/delivery-accounts/{userId}/link'
 */
    const linkForm = (args: { userId: string | number } | [userId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: link.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Api\DesktopDeliveryAccountController::link
 * @see app/Http/Controllers/Api/DesktopDeliveryAccountController.php:39
 * @route '/api/desktop/delivery-accounts/{userId}/link'
 */
        linkForm.put = (args: { userId: string | number } | [userId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: link.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    link.form = linkForm
const deliveryAccounts = {
    index: Object.assign(index, index),
link: Object.assign(link, link),
}

export default deliveryAccounts