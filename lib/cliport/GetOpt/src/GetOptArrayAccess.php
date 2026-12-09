<?php

namespace GetOpt;

/**
 * Read only array, iterator and count access for GetOpt, split out of GetOpt.php.
 * Behavior is unchanged from getopt-php.
 */
trait GetOptArrayAccess
{

    /**
     * @inheritDoc
     *
     * @return \Traversable
     * @throws \Exception
     */
    public function getIterator(): \Traversable
    {
        $result = [];

        foreach ($this->options as $option) {
            if (($value = $option->getValue()) !== null) {
                $name = $option->getLong() ?: $option->getShort();
                $result[$name] = $value;
            }
        }

        return new \ArrayIterator($result + $this->additionalOptions);
    }

    /**
     * @inheritDoc
     *
     * @param mixed $offset
     * @return bool
     */
    public function offsetExists($offset): bool
    {
        $option = $this->getOptionObject($offset);
        if ($option && $option->getValue() !== null) {
            return true;
        }

        return isset($this->additionalOptions[$offset]);
    }

    /**
     * @inheritDoc
     *
     * @param mixed $offset
     * @return mixed
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        $option = $this->getOptionObject($offset);
        if ($option) {
            return $option->getValue();
        }

        return isset($this->additionalOptions[$offset]) ? $this->additionalOptions[$offset] : null;
    }

    /**
     * @inheritDoc
     *
     * @param mixed $offset
     * @param mixed $value
     */
    public function offsetSet($offset, $value): void
    {
        throw new \LogicException('Read only array access');
    }

    /**
     * @inheritDoc
     *
     * @param mixed $offset
     * @throws \LogicException
     */
    public function offsetUnset($offset): void
    {
        throw new \LogicException('Read only array access');
    }

    /**
     * @inheritDoc
     *
     * @return int
     * @throws \Exception
     */
    public function count(): int
    {
        return $this->getIterator()->count();
    }
}
