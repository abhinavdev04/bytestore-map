-- For an existing database you want to keep (run once, with the bytestore database selected)
ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `delivery_lat` DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS `delivery_lng` DECIMAL(10,7) NULL;
