import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/call-center',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\CallCenterController::index
 * @see app/Http/Controllers/CallCenterController.php:25
 * @route '/call-center'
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
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
export const searchCustomer = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: searchCustomer.url(options),
    method: 'get',
})

searchCustomer.definition = {
    methods: ["get","head"],
    url: '/call-center/customers/search',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
searchCustomer.url = (options?: RouteQueryOptions) => {
    return searchCustomer.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
searchCustomer.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: searchCustomer.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
searchCustomer.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: searchCustomer.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
    const searchCustomerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: searchCustomer.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
        searchCustomerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: searchCustomer.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\CallCenterController::searchCustomer
 * @see app/Http/Controllers/CallCenterController.php:42
 * @route '/call-center/customers/search'
 */
        searchCustomerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: searchCustomer.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    searchCustomer.form = searchCustomerForm
/**
* @see \App\Http\Controllers\CallCenterController::storeCustomer
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
export const storeCustomer = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCustomer.url(options),
    method: 'post',
})

storeCustomer.definition = {
    methods: ["post"],
    url: '/call-center/customers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CallCenterController::storeCustomer
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
storeCustomer.url = (options?: RouteQueryOptions) => {
    return storeCustomer.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::storeCustomer
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
storeCustomer.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeCustomer.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CallCenterController::storeCustomer
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
    const storeCustomerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: storeCustomer.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::storeCustomer
 * @see app/Http/Controllers/CallCenterController.php:57
 * @route '/call-center/customers'
 */
        storeCustomerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: storeCustomer.url(options),
            method: 'post',
        })
    
    storeCustomer.form = storeCustomerForm
/**
* @see \App\Http\Controllers\CallCenterController::storeOrder
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
export const storeOrder = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOrder.url(options),
    method: 'post',
})

storeOrder.definition = {
    methods: ["post"],
    url: '/call-center/orders',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CallCenterController::storeOrder
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
storeOrder.url = (options?: RouteQueryOptions) => {
    return storeOrder.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CallCenterController::storeOrder
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
storeOrder.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOrder.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\CallCenterController::storeOrder
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
    const storeOrderForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: storeOrder.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\CallCenterController::storeOrder
 * @see app/Http/Controllers/CallCenterController.php:70
 * @route '/call-center/orders'
 */
        storeOrderForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: storeOrder.url(options),
            method: 'post',
        })
    
    storeOrder.form = storeOrderForm
const CallCenterController = { index, searchCustomer, storeCustomer, storeOrder }

export default CallCenterController