<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $cairo = Governorate::query()->where('name', 'القاهرة')->first();
        $giza = Governorate::query()->where('name', 'الجيزة')->first();

        $branches = collect([
            Branch::query()->create([
                'name' => 'فرع مدينة نصر',
                'phone' => '0222701234',
                'address' => 'شارع مصطفى النحاس، مدينة نصر، القاهرة',
                'governorate_id' => $cairo?->id,
                'is_active' => true,
            ]),
            Branch::query()->create([
                'name' => 'فرع المعادي',
                'phone' => '0227525678',
                'address' => 'شارع 9، المعادي، القاهرة',
                'governorate_id' => $cairo?->id,
                'is_active' => true,
            ]),
            Branch::query()->create([
                'name' => 'فرع الزمالك',
                'phone' => '0237359012',
                'address' => '26 يوليو، الزمالك، القاهرة',
                'governorate_id' => $cairo?->id,
                'is_active' => true,
            ]),
        ]);

        User::query()->create([
            'name' => 'عم مدبولي',
            'email' => 'admin@madbouli.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin->value,
        ]);

        User::query()->create([
            'name' => 'نورهان أحمد',
            'email' => 'callcenter@madbouli.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CallCenter->value,
        ]);

        User::query()->create([
            'name' => 'محمود حسن',
            'email' => 'callcenter2@madbouli.com',
            'password' => Hash::make('password'),
            'role' => UserRole::CallCenter->value,
        ]);

        User::query()->create([
            'name' => 'أحمد كمال',
            'email' => 'cashier.nasr@madbouli.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Cashier->value,
            'branch_id' => $branches[0]->id,
        ]);

        User::query()->create([
            'name' => 'سارة محمود',
            'email' => 'cashier.maadi@madbouli.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Cashier->value,
            'branch_id' => $branches[1]->id,
        ]);

        $products = Product::query()->orderBy('id', 'asc')->get();

        if ($products->count() < 12) {
            throw new \RuntimeException('MenuSeeder must run before DemoSeeder.');
        }

        $customers = collect([
            Customer::query()->create([
                'name' => 'محمد عبدالله',
                'phone' => '01012345678',
                'secondary_phone' => '01198765432',
                'address' => '12 شارع التسعين، التجمع الخامس',
                'governorate_id' => $cairo?->id,
                'email' => 'mohamed@example.com',
                'password' => Hash::make('password'),
                'notes' => 'يفضل التوصيل بعد 6 مساءً',
            ]),
            Customer::query()->create([
                'name' => 'فاطمة إبراهيم',
                'phone' => '01098765432',
                'address' => '15 شارع فيصل، الدقي',
                'governorate_id' => $giza?->id,
                'email' => 'fatma@example.com',
                'password' => Hash::make('password'),
            ]),
            Customer::query()->create([
                'name' => 'خالد سامي',
                'phone' => '01155556666',
                'address' => '8 شارع الهرم، الجيزة',
                'governorate_id' => $giza?->id,
                'password' => Hash::make('password'),
            ]),
            Customer::query()->create([
                'name' => 'مريم حسين',
                'phone' => '01277778888',
                'address' => '3 شارع 90، المعادي',
                'governorate_id' => $cairo?->id,
                'email' => 'mariam@example.com',
            ]),
            Customer::query()->create([
                'name' => 'عمر يوسف',
                'phone' => '01066667777',
                'address' => '22 شارع عباس العقاد، مدينة نصر',
                'governorate_id' => $cairo?->id,
            ]),
        ]);

        $callCenterUser = User::query()->where('email', 'callcenter@madbouli.com')->first();

        $this->createOrder(
            customer: $customers[0],
            branch: $branches[0],
            status: OrderStatus::Preparing,
            createdBy: $callCenterUser,
            products: [$products[1], $products[15]],
            quantities: [1.5, 6],
            deliveryFee: 25,
            notes: 'بدون مكسرات',
        );

        $this->createOrder(
            customer: $customers[1],
            branch: $branches[1],
            status: OrderStatus::OutForDelivery,
            createdBy: $callCenterUser,
            products: [$products[30], $products[42]],
            quantities: [1, 2],
            deliveryFee: 30,
        );

        $this->createOrder(
            customer: $customers[2],
            branch: $branches[0],
            status: OrderStatus::Delivered,
            createdBy: $callCenterUser,
            products: [$products[0], $products[2]],
            quantities: [2, 0.5],
            deliveryFee: 20,
        );

        $this->createOrder(
            customer: $customers[3],
            branch: null,
            status: OrderStatus::Pending,
            createdBy: null,
            products: [$products[40], $products[10]],
            quantities: [1, 1],
            deliveryFee: 35,
            notes: 'طلب أونلاين',
        );

        $this->createOrder(
            customer: $customers[4],
            branch: $branches[2],
            status: OrderStatus::Assigned,
            createdBy: $callCenterUser,
            products: [$products[3], $products[44]],
            quantities: [1, 3],
            deliveryFee: 25,
        );
    }

    /**
     * @param  list<Product>  $products
     * @param  list<float>  $quantities
     */
    private function createOrder(
        Customer $customer,
        ?Branch $branch,
        OrderStatus $status,
        ?User $createdBy,
        array $products,
        array $quantities,
        float $deliveryFee,
        ?string $notes = null,
    ): Order {
        $items = [];
        $subtotal = 0.0;

        foreach ($products as $index => $product) {
            $qty = $quantities[$index];
            $total = round($qty * (float) $product->price, 2);
            $subtotal += $total;
            $items[] = [
                'product' => $product,
                'quantity' => $qty,
                'total' => $total,
            ];
        }

        $subtotal = round($subtotal, 2);
        $deliveryFee = round($deliveryFee, 2);

        $order = Order::query()->create([
            'order_number' => Order::generateOrderNumber(),
            'customer_id' => $customer->id,
            'created_by_id' => $createdBy?->id,
            'branch_id' => $branch?->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $subtotal + $deliveryFee,
            'order_notes' => $notes,
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'product_id' => $item['product']->id,
                'quantity_or_weight' => (string) $item['quantity'],
                'unit_price' => $item['product']->price,
                'total_price' => $item['total'],
            ]);
        }

        return $order;
    }
}
