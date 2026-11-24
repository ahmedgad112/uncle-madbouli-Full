import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
export const search = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})

search.definition = {
    methods: ["get","head"],
    url: '/call-center/customers/search',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
search.url = (options?: RouteQueryOptions) => {
    return search.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
search.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: search.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
search.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: search.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
    const searchForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: search.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
        searchForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: search.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\CallCenterController::search
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
        searchForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: search.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    search.form = searchForm
/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/call-center/customers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::store
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
const customers = {
    search: Object.assign(search, search),
store: Object.assign(store, store),
}

export default customers