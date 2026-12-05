<?php

error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
	if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
	return false;
});

spl_autoload_register(function ($class) {
	$file = dirname(__DIR__).DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.str_replace('\\', DIRECTORY_SEPARATOR, $class).'.php';
	if (is_file($file)) require $file;
});

function check($condition, $message) {
	if (!$condition) throw new RuntimeException($message);
}

class TestDisplay implements Pipa\Error\ErrorDisplay {
	public $count = 0;

	function display(Pipa\Error\ErrorInfo $info) {
		$this->count++;
	}
}

$all = new TestDisplay();
$empty = new TestDisplay();
Pipa\Error\ErrorHandler::addDisplay($all);
Pipa\Error\ErrorHandler::addDisplay($empty, '');
Pipa\Error\ErrorHandler::setContext(null);
Pipa\Error\ErrorHandler::display(new Pipa\Error\ErrorInfo('test', E_WARNING, 'test', 1, array()));
check($all->count === 1 && $empty->count === 1, 'Null context should dispatch to the empty-string context');

$action = new Pipa\Dispatch\Action(function (?DateTime $date = null) { return $date; });
$reflector = $action->getReflector();
$parameter = $reflector->getParameters()[0];
check($parameter->isOptional() && $parameter->getDefaultValue() === null, 'Nullable parameter default');
$date = $action->castParameter($parameter, '2026-01-02');
check($date instanceof DateTime && $action->invoke($reflector, array($date)) === $date, 'Closure action and date conversion');
check($action->castParameter($parameter, '') === null, 'Empty date conversion');

$namedAction = new Pipa\Dispatch\Action('strlen');
check($namedAction->invoke($namedAction->getReflector(), array('test')) === 4, 'Named function action');
$methodAction = new Pipa\Dispatch\Action(array(new DateTime('2026-01-02'), 'format'));
check($methodAction->invoke($methodAction->getReflector(), array('Y-m-d')) === '2026-01-02', 'Method action');

$number = new Pipa\Parser\Std\Rule\Number();
check($number->toNode($number->match('12.5')) === 12.5, 'Number parsing');

echo "PHP compatibility checks passed\n";
