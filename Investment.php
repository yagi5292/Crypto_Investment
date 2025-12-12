// database/migrations/2024_01_01_000003_create_transactions_table.php
Schema::create('transactions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->string('transaction_id')->unique();
    $table->enum('type', ['deposit', 'withdrawal', 'buy', 'sell', 'transfer']);
    $table->string('cryptocurrency');
    $table->decimal('amount', 18, 8);
    $table->decimal('price', 18, 8);
    $table->decimal('total', 18, 8);
    $table->string('status')->default('pending');
    $table->json('metadata')->nullable();
    $table->timestamps();
});