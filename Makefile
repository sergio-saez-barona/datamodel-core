#
# Generates, with cdt-datamodel-tool, the PHP code of the root types (cdml/core-types.cdml)
# in auto/ (not versioned) to be used as a template of this package. The code is NOT copied
# automatically: the hand-written parts of the package have to be merged manually.
#
CDMT = cdt-datamodel-tool
CDML_DIR = cdml
FILES = ${CDML_DIR}/core-types.cdml
.PHONY : default php clean
default: php
php: clean
	@echo "\n### Generating PHP code ...\n"
	@${CDMT} php -I ${CDML_DIR} -o auto ${FILES}
clean:
	@rm -rf auto
