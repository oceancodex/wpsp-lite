<?php

namespace WPSPLITE\App\Widen\Exceptions;

use WPSPLITE\App\Widen\Integrations\LaravelIgnition\LaravelIgnition;
use WPSPLITE\App\Widen\Traits\InstancesTrait;
use WPSPLITE\Funcs;

/**
 * @property \WPSPLITE\Funcs $funcs
 */
class Handler extends \WPSPCORELITE\App\Exceptions\Handler {

	use InstancesTrait;

	public $dontReport = [
		//
	];

	public $dontFlash = [
		'current_password',
		'password',
		'password_confirmation',
	];

	/*
	 *
	 */

	public function render(\Throwable $e) {
		parent::render($e);

		// AuthenticationException.
		if ($e instanceof \WPSPLITE\App\Exceptions\AuthenticationException) {
			$this->handleAuthenticationException($e);
			exit;
		}

		// AuthorizationException.
		if (
			$e instanceof \WPSPLITE\App\Exceptions\AuthorizationException
			|| $e instanceof \Illuminate\Auth\Access\AuthorizationException
		) {
			$this->handleAuthorizationException($e);
			exit;
		}

		// HttpException.
		if ($e instanceof \WPSPLITE\App\Exceptions\HttpException) {
			$this->handleHttpException($e);
			exit;
		}

		// TokenMismatchException.
		if ($e instanceof \Illuminate\Session\TokenMismatchException) {
			setcookie(
				Funcs::config('session.cookie'),
				'',
				time() - 3600,
				Funcs::config('session.path'),
				Funcs::config('session.domain'),
				Funcs::config('session.secure'),
				Funcs::config('session.http_only')
			);
			$this->handleHttpException($e);
			exit;
		}

		// ValidationException -> InvalidDataException.
		if ($e instanceof \Illuminate\Validation\ValidationException) {
//			$this->handleValidationException($e);
			(new \WPSPLITE\App\Exceptions\InvalidDataException($e->getMessage(), 422, $e))->render();
			exit;
		}

		// ModelNotFoundException -> ModelNotFoundException.
		if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
//			$this->handleModelNotFoundException($e);
			(new \WPSPLITE\App\Exceptions\ModelNotFoundException($e->getModel(), $e->getMessage()))->render();
			exit;
		}

		// QueryException.
		if ($e instanceof \WPSPLITE\App\Exceptions\QueryException) {
			$this->handleQueryException($e);
			exit;
		}

		// Nếu có Ignition (chỉ in ra HTML, nên bỏ qua khi request cần JSON).
		if (Funcs::config('app.debug_handler') == 'ignition' && class_exists('\Spatie\Ignition\Ignition') && !$this->shouldReturnJson()) {
			$ignition = $this->funcs->_getApplication()->make(LaravelIgnition::class);
			$ignition->handle($e);
		}

		// Các exception khác.
		$this->fallbackException($e);
	}

	public function report(\Throwable $e) {
		parent::report($e);

		if (Funcs::config('app.debug') || Funcs::config('app.debug') == 'true') {
			error_log(sprintf(
				'[%s] %s in %s:%s',
				get_class($e),
				$e->getMessage(),
				$e->getFile(),
				$e->getLine()
			));
		}
	}

}