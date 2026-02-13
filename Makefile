.PHONY: clean deps

clean:
	rm -rf .Build/

deps:
	composer install

update:
	composer update -W
