import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/codes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\CodeController::index
 * @see app/Http/Controllers/Admin/CodeController.php:19
 * @route '/admin/codes'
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
* @see \App\Http\Controllers\Admin\CodeController::store
 * @see app/Http/Controllers/Admin/CodeController.php:41
 * @route '/admin/codes'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/codes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\CodeController::store
 * @see app/Http/Controllers/Admin/CodeController.php:41
 * @route '/admin/codes'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CodeController::store
 * @see app/Http/Controllers/Admin/CodeController.php:41
 * @route '/admin/codes'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\CodeController::store
 * @see app/Http/Controllers/Admin/CodeController.php:41
 * @route '/admin/codes'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\CodeController::store
 * @see app/Http/Controllers/Admin/CodeController.php:41
 * @route '/admin/codes'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\Admin\CodeController::bulkStore
 * @see app/Http/Controllers/Admin/CodeController.php:59
 * @route '/admin/codes/bulk'
 */
export const bulkStore = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bulkStore.url(options),
    method: 'post',
})

bulkStore.definition = {
    methods: ["post"],
    url: '/admin/codes/bulk',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\CodeController::bulkStore
 * @see app/Http/Controllers/Admin/CodeController.php:59
 * @route '/admin/codes/bulk'
 */
bulkStore.url = (options?: RouteQueryOptions) => {
    return bulkStore.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CodeController::bulkStore
 * @see app/Http/Controllers/Admin/CodeController.php:59
 * @route '/admin/codes/bulk'
 */
bulkStore.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: bulkStore.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\CodeController::bulkStore
 * @see app/Http/Controllers/Admin/CodeController.php:59
 * @route '/admin/codes/bulk'
 */
    const bulkStoreForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: bulkStore.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\CodeController::bulkStore
 * @see app/Http/Controllers/Admin/CodeController.php:59
 * @route '/admin/codes/bulk'
 */
        bulkStoreForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: bulkStore.url(options),
            method: 'post',
        })
    
    bulkStore.form = bulkStoreForm
/**
* @see \App\Http\Controllers\Admin\CodeController::update
 * @see app/Http/Controllers/Admin/CodeController.php:110
 * @route '/admin/codes/{discountCode}'
 */
export const update = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/codes/{discountCode}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\CodeController::update
 * @see app/Http/Controllers/Admin/CodeController.php:110
 * @route '/admin/codes/{discountCode}'
 */
update.url = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { discountCode: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { discountCode: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    discountCode: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        discountCode: typeof args.discountCode === 'object'
                ? args.discountCode.id
                : args.discountCode,
                }

    return update.definition.url
            .replace('{discountCode}', parsedArgs.discountCode.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CodeController::update
 * @see app/Http/Controllers/Admin/CodeController.php:110
 * @route '/admin/codes/{discountCode}'
 */
update.put = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

    /**
* @see \App\Http\Controllers\Admin\CodeController::update
 * @see app/Http/Controllers/Admin/CodeController.php:110
 * @route '/admin/codes/{discountCode}'
 */
    const updateForm = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\CodeController::update
 * @see app/Http/Controllers/Admin/CodeController.php:110
 * @route '/admin/codes/{discountCode}'
 */
        updateForm.put = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
/**
* @see \App\Http\Controllers\Admin\CodeController::destroy
 * @see app/Http/Controllers/Admin/CodeController.php:128
 * @route '/admin/codes/{discountCode}'
 */
export const destroy = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/codes/{discountCode}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\CodeController::destroy
 * @see app/Http/Controllers/Admin/CodeController.php:128
 * @route '/admin/codes/{discountCode}'
 */
destroy.url = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { discountCode: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { discountCode: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    discountCode: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        discountCode: typeof args.discountCode === 'object'
                ? args.discountCode.id
                : args.discountCode,
                }

    return destroy.definition.url
            .replace('{discountCode}', parsedArgs.discountCode.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CodeController::destroy
 * @see app/Http/Controllers/Admin/CodeController.php:128
 * @route '/admin/codes/{discountCode}'
 */
destroy.delete = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\Admin\CodeController::destroy
 * @see app/Http/Controllers/Admin/CodeController.php:128
 * @route '/admin/codes/{discountCode}'
 */
    const destroyForm = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\CodeController::destroy
 * @see app/Http/Controllers/Admin/CodeController.php:128
 * @route '/admin/codes/{discountCode}'
 */
        destroyForm.delete = (args: { discountCode: number | { id: number } } | [discountCode: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const codes = {
    index: Object.assign(index, index),
store: Object.assign(store, store),
bulkStore: Object.assign(bulkStore, bulkStore),
update: Object.assign(update, update),
destroy: Object.assign(destroy, destroy),
}

export default codes