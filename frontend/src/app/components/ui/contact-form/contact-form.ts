import { Component, inject, input, output, effect, viewChild, signal } from '@angular/core';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { FormBuilder, FormGroupDirective, ReactiveFormsModule, Validators } from '@angular/forms';
import { ContactMessageRequest } from '@generated';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { Turnstile } from '@shared/ui/turnstile/turnstile';
import { environment } from '@environments/environment';

@Component({
  imports: [
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    ReactiveFormsModule,
    MatProgressSpinnerModule,
    Turnstile,
  ],
  selector: 'app-contact-form',
  styleUrl: './contact-form.scss',
  templateUrl: './contact-form.html',
})
export class ContactForm {
  private readonly fb = inject(FormBuilder);
  private readonly formDirective = viewChild.required(FormGroupDirective);
  private readonly turnstile = viewChild.required(Turnstile);

  readonly siteKey = environment.turnstileSiteKey;
  readonly isSubmitting = input(false);
  readonly submissionSucceeded = input(false);
  readonly emitForm = output<ContactMessageRequest>();
  protected readonly token = signal<string | null>(null);

  form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(3)]],
    surname: ['', [Validators.required, Validators.minLength(3)]],
    email: ['', [Validators.required, Validators.email]],
    message: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(1000)]],
  });

  constructor() {
    effect(() => {
      if (this.submissionSucceeded()) {
        this.formDirective().resetForm();
      }
    });
  }

  onSubmit(): void {
    const token = this.token();

    if (this.form.invalid || !token) {
      this.form.markAllAsTouched();

      return;
    }

    this.emitForm.emit({ ...this.form.getRawValue(), token });
    this.turnstile().reset();
  }
}
