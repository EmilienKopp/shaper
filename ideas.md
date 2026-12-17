```php

class OrderEntity extends AggregateRoot {

  use EnforcesShapes;

  public function __construct(
    #[Shape('email')] public private(set) string $email,
    #[Shape('array|min:1')] public private(set) string $item_ids,
  )

  public function needsAtLeastOneItem(): Invariant
  {
    return $this->enforceShape($this->item_ids);
  }
}
```

And the enforceShape would Reflect, find #Shape for that property name,
and create the corresponding invariant:

```php
//Equivalent to:
Invariant::make(fn() => count($this->item_ids) >= 1);
```

With a default message exactly as validation does.

This would allow easy enforcement of what the type system can never truly enforce, but as close to a type system as can be,
reusable, composable, greppable, testable.
